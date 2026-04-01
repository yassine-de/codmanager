import { getFromLocalStorage, saveInLocalStorage } from '@/utils/local-storage';
import { defineStore } from 'pinia';

const initialState = {
    confirmation_statuses: getFromLocalStorage('confirmation_statuses', []),
    delivery_statuses: getFromLocalStorage('delivery_statuses', []),

    fetched: false,
}

export const useStatusStore = defineStore('statusStore', {
    state: () => initialState,

    getters: {},

    actions: {
        setConfirmationStatuses(value) {
            this.confirmation_statuses = value;
            saveInLocalStorage('confirmation_statuses', value);
        },

        setDeliveryStatuses(value) {
            this.delivery_statuses = value;
            saveInLocalStorage('delivery_statuses', value);
        },

        setFetched(value) {
            this.fetched = value;
        }

    }
});