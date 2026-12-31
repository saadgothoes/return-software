import QrScanner from 'qr-scanner';

/**
 * Camera QR scanner. Once a code is read, the page opens
 * `data-url?qr=<scanned value>` so the server can look the parcel up.
 */
const root = document.querySelector('[data-scanner]');

const part = (name) => root.querySelector(`[data-scanner-${name}]`);

const video = part('video');
const viewport = part('viewport');
const startButton = part('start');
const stopButton = part('stop');
const torchButton = part('torch');
const status = part('status');
const idle = part('idle');

let scanner = null;
let handled = false;

const show = (element, visible) => {
    element.hidden = !visible;
};

const setStatus = (message, isError = false) => {
    status.textContent = message;
    status.classList.toggle('text-red-700', isError);
    status.classList.toggle('text-slate-600', !isError);
    show(status, message !== '');
};

const explain = (error) => {
    const text = String(error?.name ?? error);

    if (/NotAllowed|Permission/i.test(text)) {
        return 'Camera permission was denied. Allow camera access for this site in your browser settings, then try again.';
    }

    if (/NotFound|Camera not found/i.test(text)) {
        return 'No camera was found on this device. Type the QR ID below instead.';
    }

    if (/NotReadable|TrackStart/i.test(text)) {
        return 'The camera is in use by another app. Close it and try again.';
    }

    return 'Could not start the camera. Type the QR ID below instead.';
};

const open = (value) => {
    const url = new URL(root.dataset.url, window.location.origin);
    url.searchParams.set('qr', value);
    window.location.assign(url);
};

const onDecode = (result) => {
    const value = result.data.trim();

    if (handled || value === '') {
        return;
    }

    handled = true;
    navigator.vibrate?.(80);
    scanner.stop();
    setStatus(`Scanned ${value}`);
    open(value);
};

const stop = () => {
    scanner?.stop();
    show(viewport, false);
    show(idle, true);
    show(stopButton, false);
    show(torchButton, false);
    show(startButton, true);
};

const start = async () => {
    setStatus('');

    if (!window.isSecureContext) {
        setStatus('The camera only works on a secure (HTTPS) connection. Type the QR ID below instead.', true);

        return;
    }

    if (!(await QrScanner.hasCamera())) {
        setStatus(explain('Camera not found'), true);

        return;
    }

    show(viewport, true);
    show(idle, false);
    show(startButton, false);
    show(stopButton, true);

    try {
        scanner ??= new QrScanner(video, onDecode, {
            preferredCamera: 'environment',
            maxScansPerSecond: 12,
            highlightScanRegion: false,
            highlightCodeOutline: true,
            returnDetailedScanResult: true,
        });

        await scanner.start();
        show(torchButton, await scanner.hasFlash());
    } catch (error) {
        stop();
        setStatus(explain(error), true);
    }
};

startButton.addEventListener('click', start);
stopButton.addEventListener('click', stop);
torchButton.addEventListener('click', () => scanner?.toggleFlash());
window.addEventListener('pagehide', () => scanner?.destroy());

if (root.dataset.autostart === 'true') {
    start();
}
