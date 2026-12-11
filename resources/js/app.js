import './../../vendor/power-components/livewire-powergrid/resources/js/powergrid.js'
import { registerPosCart } from './pos-cart'

document.addEventListener('alpine:init', () => {
    registerPosCart(window.Alpine)
})
