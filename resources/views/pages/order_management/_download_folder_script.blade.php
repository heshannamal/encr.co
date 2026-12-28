function downloadFolder(folderPath) {
    const progressBar = $('#progress-bar');
    const progressText = $('#progress-text');
    const megabyte = 1024 * 1024;
    const formatSize = (bytes) => (bytes / megabyte).toLocaleString(undefined, {
        maximumFractionDigits: 2
    }) + ' MB';

    function finishDownload() {
        progressBar.removeClass('is-indeterminate');
        hideProgressModal();
    }

    $('#progress-headding').text('Downloading Files...');
    $('#progress-sub-headding').text('Please wait while your files are being downloaded.');
    progressBar.css('width', '').addClass('is-indeterminate');
    progressText.text('Total size: calculating while the ZIP is prepared...');

    $.ajax({
        url: '{{ url("/download-folder") }}',
        method: 'GET',
        data: { folderPath: folderPath },
        xhrFields: { responseType: 'blob' },
        xhr: function() {
            const xhr = $.ajaxSettings.xhr();
            let zipSize = 0;
            xhr.addEventListener('readystatechange', function() {
                if (xhr.readyState === XMLHttpRequest.HEADERS_RECEIVED && xhr.status === 200) {
                    zipSize = Number(xhr.getResponseHeader('X-Zip-Size') || xhr.getResponseHeader('Content-Length'));
                    if (zipSize > 0) {
                        progressText.text(`${formatSize(zipSize)} total / 0 MB downloaded`);
                    }
                }
            });
            xhr.addEventListener('progress', function(event) {
                const downloadedSize = formatSize(event.loaded);
                const total = zipSize || (event.lengthComputable ? event.total : 0);
                if (total > 0) {
                    const percent = Math.min(100, Math.floor(event.loaded / total * 100));
                    progressBar.removeClass('is-indeterminate').css('width', percent + '%');
                    progressText.text(`${formatSize(total)} total / ${downloadedSize} downloaded · ${percent}%`);
                } else {
                    progressBar.css('width', '').addClass('is-indeterminate');
                    progressText.text(`Total size unavailable / ${downloadedSize} downloaded`);
                }
            });
            return xhr;
        },
        success: function(blob) {
            const totalSize = formatSize(blob.size);
            progressBar.removeClass('is-indeterminate').css('width', '100%');
            progressText.text(`${totalSize} total / ${totalSize} downloaded · 100%`);

            const link = document.createElement('a');
            link.href = window.URL.createObjectURL(blob);
            link.download = folderPath.split(/[\\/]/).pop() + '.zip';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function() {
                window.URL.revokeObjectURL(link.href);
            }, 1000);
            setTimeout(finishDownload, 600);
        },
        error: function() {
            finishDownload();
            alert('Failed to download the folder.');
        }
    });
}
