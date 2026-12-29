<?php

namespace App\Http\Controllers;

use App\Services\EncoreMediaService;
use App\Services\UserDriveService;
use App\Services\WebDav\Locks;
use App\Services\WebDav\LaravelSapi;
use App\Services\WebDav\Storage;
use App\Services\WebDav\Tree;
use Illuminate\Http\Request;
use Sabre\DAV;
use Sabre\HTTP;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorageDavController extends Controller
{
    public function handle(Request $request, UserDriveService $drive, EncoreMediaService $media)
    {
        if (!class_exists(DAV\Server::class)) {
            return response('WebDAV is not installed. Contact your administrator.', 503);
        }
        $storage = new Storage($request->user(), $drive, $media);
        $server = new DAV\Server(new Tree($storage), new LaravelSapi());
        $server->debugExceptions = false;
        $server->setBaseUri($request->attributes->get('web_disk_internal_base_uri', rtrim($request->getBaseUrl(), '/') . '/dav/'));
        $server->on('beforeMove', function ($source, $destination) use ($storage) {
            $storage->checkTransfer($source, $destination);
        });
        $server->on('beforeCopy', function ($source, $destination) use ($storage) {
            $storage->checkTransfer($source, $destination, false);
        });
        $server->on('beforeMethod:LOCK', function ($davRequest) use ($storage) {
            $storage->assertWrite($davRequest->getPath());
        }, 5);
        $server->on('beforeMethod:UNLOCK', function ($davRequest) use ($storage) {
            $storage->assertWrite($davRequest->getPath());
        }, 5);

        // Serialize DAV metadata changes and lock-file transactions on this deployment.
        // This directory must not be inside a mounted Web Disk directory.
        $directory = storage_path('framework/webdav');
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            return response('WebDAV lock storage is unavailable.', 503);
        }
        $gate = fopen($directory . '/request.lock', 'c');
        if (!$gate || !flock($gate, LOCK_EX | LOCK_NB)) {
            if ($gate) { fclose($gate); }
            return response('Storage is busy; retry this request.', 503)->header('Retry-After', '1');
        }
        try {
            $server->addPlugin(new DAV\Locks\Plugin(new Locks($directory, $request->user()->id)));
            $davRequest = new HTTP\Request($request->method(), $request->getRequestUri(),
                $request->headers->all(), $request->getContent(true));
            $davRequest->setBaseUrl($server->getBaseUri());
            $davResponse = new HTTP\Response();
            $server->httpRequest = $davRequest;
            $server->httpResponse = $davResponse;
            // invokeMethod avoids Sabre sending headers/output outside Laravel's response.
            $server->invokeMethod($davRequest, $davResponse, false);
            $body = $davResponse->getBody();
            $length = $davResponse->getHeader('Content-Length');
            $response = new StreamedResponse(function () use ($body, $length) {
                if (is_resource($body)) {
                    $output = fopen('php://output', 'wb');
                    if ($length !== null) {
                        stream_copy_to_stream($body, $output, (int) $length);
                    } else {
                        stream_copy_to_stream($body, $output);
                    }
                    fclose($output);
                    fclose($body);
                } elseif (is_callable($body)) {
                    $body();
                } else {
                    echo $body;
                }
            }, $davResponse->getStatus(), $davResponse->getHeaders());
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            return $response;
        } catch (DAV\Exception $exception) {
            return response($this->errorXml($exception->getMessage()), $exception->getHTTPCode(),
                ['Content-Type' => 'application/xml; charset=utf-8'] + $exception->getHTTPHeaders($server));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            return response($this->errorXml('Storage operation denied.'), $exception->getStatusCode(),
                ['Content-Type' => 'application/xml; charset=utf-8']);
        } catch (\Throwable $exception) {
            report($exception);
            return response($this->errorXml('Storage operation failed. Contact your administrator.'), 500,
                ['Content-Type' => 'application/xml; charset=utf-8']);
        } finally {
            flock($gate, LOCK_UN);
            fclose($gate);
        }
    }

    private function errorXml($message)
    {
        return '<?xml version="1.0" encoding="utf-8"?><d:error xmlns:d="DAV:"><d:responsedescription>'
            . htmlspecialchars($message, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</d:responsedescription></d:error>';
    }
}
