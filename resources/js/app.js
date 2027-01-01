import './pwa';
import './forms';
import './dropdown';
import './navigation';
import './product-list';

// iOS Safari ignores the viewport's zoom lock, so pinch gestures are cancelled here.
document.addEventListener('gesturestart', (event) => event.preventDefault());
import './toast';

if (document.querySelector('[data-scanner]')) {
    import('./scanner');
}
