export function call(component, signed, action, data) {
    return BX.ajax.runComponentAction(component, action, {
        mode: 'class',
        signedParameters: signed,
        data: data || {},
    }).then(function (response) {
        return response.data;
    });
}

export function postChunk(component, signed, fields, blob, onProgress) {
    return new Promise(function (resolve, reject) {
        var xhr = new XMLHttpRequest();
        var body = new FormData();
        body.append('signedParameters', signed);
        body.append('sessid', BX.bitrix_sessid());
        Object.keys(fields).forEach(function (key) {
            body.append(key, fields[key]);
        });
        body.append('chunk', blob, 'chunk');
        xhr.open('POST', '/bitrix/services/main/ajax.php?mode=class&c=' + encodeURIComponent(component) + '&action=uploadChunk');
        xhr.upload.onprogress = function (event) {
            if (event.lengthComputable && onProgress) {
                onProgress(event.loaded);
            }
        };
        xhr.onload = function () {
            var payload = {};
            try {
                payload = JSON.parse(xhr.responseText);
            } catch (error) {
                reject(new Error('network'));
                return;
            }
            if (xhr.status >= 500 || payload.status === 'error') {
                reject(payload.errors ? payload : new Error('network'));
                return;
            }
            resolve(payload.data || {});
        };
        xhr.onerror = function () {
            reject(new Error('network'));
        };
        xhr.send(body);
    });
}
