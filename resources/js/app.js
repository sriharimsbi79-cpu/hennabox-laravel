import Alpine from 'alpinejs';
import orderForm from './order-form';

window.Alpine = Alpine;
Alpine.data('orderForm', orderForm);
Alpine.start();
