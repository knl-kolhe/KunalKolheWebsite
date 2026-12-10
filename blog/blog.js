document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-share-url]').forEach(function (button) {
        button.addEventListener('click', function () {
            var rawUrl = button.getAttribute('data-share-url') || window.location.href;
            var url = rawUrl;
            try {
                url = new URL(rawUrl, window.location.href).href;
            } catch (error) {
                url = window.location.href;
            }

            var title = button.getAttribute('data-share-title') || document.title;
            var status = button.parentElement
                ? button.parentElement.querySelector('[data-share-status]')
                : null;

            function setStatus(text) {
                if (status) {
                    status.textContent = text;
                }
            }

            if (navigator.share) {
                setStatus('Opening share…');
                navigator.share({ title: title, url: url }).then(function () {
                    setStatus('Shared.');
                }).catch(function (error) {
                    if (error && error.name === 'AbortError') {
                        setStatus('');
                        return;
                    }
                    setStatus('Could not share automatically. Copy the address bar instead.');
                });
                return;
            }

            if (navigator.clipboard && window.isSecureContext) {
                setStatus('Copying link…');
                navigator.clipboard.writeText(url).then(function () {
                    setStatus('Link copied to clipboard.');
                }).catch(function () {
                    copyWithTextarea(url, setStatus);
                });
                return;
            }

            setStatus('Copying link…');
            copyWithTextarea(url, setStatus);
        });
    });

    function copyWithTextarea(url, setStatus) {
        var input = document.createElement('textarea');
        input.value = url;
        input.setAttribute('readonly', '');
        input.style.position = 'absolute';
        input.style.left = '-9999px';
        document.body.appendChild(input);
        input.select();
        var copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (error) {
            copied = false;
        }
        document.body.removeChild(input);
        setStatus(copied ? 'Link copied to clipboard.' : 'Copy this link: ' + url);
    }
});
