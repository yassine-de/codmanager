<?php

/**
 * Delivery provider configuration.
 *
 * To add a new delivery company:
 *  1. Create a service class implementing App\Contracts\DeliveryServiceInterface
 *     inside app/Services/Delivery/
 *  2. Add an env variable for the internal system user ID of that company,
 *     e.g. MYCOMPANY_DELIVERY_USER_ID=105
 *  3. Register it below:
 *     env('MYCOMPANY_DELIVERY_USER_ID') => \App\Services\Delivery\MyCompanyService::class,
 *  4. Run the migration if a new city-ID column is needed for city mapping.
 */

return [

    /**
     * Maps internal system user IDs (delivery_id on orders) to their
     * corresponding delivery service implementation.
     */
    'providers' => [
        env('ORIO_DELIVERY_USER_ID') => \App\Services\Delivery\OrioService::class,
    ],

];
