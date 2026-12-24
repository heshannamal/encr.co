const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('resources/views/pages/user_storage/index.blade.php', 'utf8');
const code = source.slice(source.indexOf('    async function verifyResumeFile('), source.lastIndexOf('\n});'));
function setup(request) {
    const elements = {};
    const events = {};
    const context = {
        document: {getElementById(id) { return elements[id] ||= {addEventListener(type, fn) { this[type] = fn; }}; }},
        window: {crypto: require('node:crypto').webcrypto, addEventListener(type, fn) { events[type] = fn; }, location: {reload() { context.reloaded = true; }}},
        uploadPanel: {classList: {add() {}}}, uploadMessage: {}, uploadProgress: {style: {}},
        startUrl: '/start', statusUrlTemplate: '/__UPLOAD__/status', chunkUrlTemplate: '/__UPLOAD__/chunk', completeUrlTemplate: '/__UPLOAD__/complete',
        currentParentId: '', csrf: 'test', navigator: {onLine: true}, FormData, Set,
        updateUploadCard(job, label, state, percent) { context.cardStatus = {label, state, percent}; }, alert() {}, setTimeout(fn) { fn(); }, jsonRequest: (...args) => request(context, ...args)
    };
    vm.createContext(context);
    vm.runInContext(code, context);
    context.uploadQueue = [{file: {name: 'large.bin', size: 10, slice(a,b) { return new Blob(['x'.repeat(b-a)]); }}, session: {upload_id: 7, total_chunks: 3, chunk_size: 4}}];
    return {context, elements, events};
}
test('pause finishes current chunk; resume queries server and skips saved chunks', async () => {
    const sent = [];
    let saved = [];
    const {context, elements} = setup(async (ctx, url, options) => {
        if (url.endsWith('/status')) return {status: 'pending', received_chunks: saved.slice()};
        if (url.endsWith('/chunk')) {
            const index = Number(options.body.get('index'));
            sent.push(index); saved.push(index);
            if (index === 0) elements.pendingUploadsGrid.click({target: {closest() { return {dataset: {action: 'pause', resumeUpload: '7'}}; }}});
        }
        return {success: true};
    });
    await context.runUploadQueue();
    assert.deepEqual(sent, [0]);
    assert.equal(context.uploadQueue.length, 1);
    assert.match(context.cardStatus.label, /Paused/);
    await context.runUploadQueue();
    assert.deepEqual(sent, [0,1,2]);
    assert.equal(context.reloaded, true);
});
test('lost chunk response preserves queue and resume skips acknowledged server data', async () => {
    const sent = [];
    let saved = [];
    const {context} = setup(async (ctx, url, options) => {
        if (url.endsWith('/status')) return {status: 'pending', received_chunks: saved.slice()};
        if (url.endsWith('/chunk')) {
            const index = Number(options.body.get('index'));
            sent.push(index); saved.push(index);
            if (index === 0) { ctx.navigator.onLine = false; throw new Error('Network lost'); }
        }
        return {success: true};
    });
    await context.runUploadQueue();
    assert.equal(context.waitingForConnection, true);
    assert.equal(context.uploadQueue.length, 1);
    context.navigator.onLine = true;
    await context.runUploadQueue();
    assert.deepEqual(sent, [0,1,2]);
    assert.equal(context.reloaded, true);
});
test('lost completion response is recovered without uploading or finalizing twice', async () => {
    const calls = [];
    const {context} = setup(async (ctx, url) => {
        calls.push(url);
        return {status: 'completed', received_chunks: []};
    });
    await context.runUploadQueue();
    assert.deepEqual(calls, ['/7/status']);
    assert.equal(context.reloaded, true);
});
test('reload recovery verifies original file and continues the existing session', async () => {
    const calls = [];
    const status = {success: true, status: 'pending', upload_id: 7, total_size: 10, chunk_size: 4, total_chunks: 3, received_chunks: [0], chunk_hashes: {0: require('node:crypto').createHash('sha256').update('abcd').digest('hex')}};
    const {context, elements} = setup(async (ctx, url, options) => {
        calls.push(url);
        if (url.includes('/status')) return status;
        if (url.endsWith('/chunk')) assert.notEqual(options.body.get('index'), '0');
        return {success: true};
    });
    context.uploadQueue = [];
    context.selectedUploadId = '7';
    elements.resumeSavedUploadInput.files = [new File(['abcdefghij'], 'large.bin')];
    await elements.resumeSavedUploadInput.change();
    assert.equal(calls.includes('/start'), false);
    assert.equal(calls.filter(url => url.endsWith('/chunk')).length, 2);
    assert.equal(context.reloaded, true);
});
test('wrong file with matching size is rejected before sending chunks', async () => {
    const calls = [];
    const {context, elements} = setup(async (ctx, url) => {
        calls.push(url);
        return {status: 'pending', total_size: 10, chunk_size: 4, received_chunks: [0], chunk_hashes: {0: require('node:crypto').createHash('sha256').update('abcd').digest('hex')}};
    });
    context.uploadQueue = [];
    context.selectedUploadId = '7';
    elements.resumeSavedUploadInput.files = [new File(['XXXXXXXXXX'], 'large.bin')];
    await elements.resumeSavedUploadInput.change();
    assert.match(context.cardStatus.label, /does not match/);
    assert.equal(context.uploadQueue.length, 0);
    assert.deepEqual(calls, ['/7/status?verify=1']);
});
