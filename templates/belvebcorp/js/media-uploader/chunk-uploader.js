import { postChunk } from './api.js';

function wait(ms) {
    return new Promise(function (resolve) {
        setTimeout(resolve, ms);
    });
}

function errorCode(error) {
    return error && error.errors && error.errors[0] && error.errors[0].code;
}

async function sendChunk(options, attempt, busyAttempt) {
    try {
        return await postChunk(options.component, options.signed, options.fields, options.blob, options.onProgress);
    } catch (error) {
        if (errorCode(error) === 'busy' && busyAttempt < 9) {
            await wait(2000);
            return sendChunk(options, attempt, busyAttempt + 1);
        }
        if (attempt >= 5) {
            throw error;
        }
        await wait(1000 * Math.pow(2, attempt));
        return sendChunk(options, attempt + 1, 0);
    }
}

async function uploadOne(file, upload, context) {
    var offset = upload.received || 0;
    while (offset < file.size) {
        if (context.stopped()) {
            return;
        }
        var end = Math.min(file.size, offset + context.chunkBytes);
        var data = await sendChunk({
            component: context.component,
            signed: context.signed,
            fields: {
                jobId: context.jobId,
                uploadId: upload.id,
                offset: String(offset),
            },
            blob: file.slice(offset, end),
            onProgress: function (loaded) {
                context.onBytes(upload.id, offset + loaded);
            },
        }, 0, 0);
        var received = Number(data.received);
        if (!Number.isFinite(received)) {
            throw new Error('network');
        }
        offset = received;
        upload.received = received;
        context.onBytes(upload.id, received);
    }
}

export async function uploadAll(context) {
    var queue = context.pairs.slice();
    var width = context.kind === 'zip' ? 1 : context.parallel;
    var workers = [];
    for (var i = 0; i < width; i++) {
        workers.push((async function () {
            while (queue.length && !context.stopped()) {
                var pair = queue.shift();
                await uploadOne(pair.file, pair.upload, context);
            }
        })());
    }
    await Promise.all(workers);
}
