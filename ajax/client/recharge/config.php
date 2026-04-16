<?php
/**
 * Recharge Configuration
 * Contains supported banks, cards, and recharge settings
 */

return [
    // Supported card types
    'supported_cards' => [
        'VIETTEL' => [
            'name' => 'Viettel',
            'display_name' => 'Thẻ Viettel',
            'icon' => '📱',
            'color' => '#e60c0c',
            'amounts' => [10000, 20000, 30000, 50000, 100000, 200000, 300000, 500000]
        ],
        'VINAPHONE' => [
            'name' => 'Vinaphone',
            'display_name' => 'Thẻ Vinaphone',
            'icon' => '📱',
            'color' => '#1b4d89',
            'amounts' => [10000, 20000, 30000, 50000, 100000, 200000, 300000, 500000]
        ],
        'MOBIFONE' => [
            'name' => 'Mobifone',
            'display_name' => 'Thẻ Mobifone',
            'icon' => '📱',
            'color' => '#0066b3',
            'amounts' => [10000, 20000, 30000, 50000, 100000, 200000, 300000, 500000]
        ]
    ],

    // Supported banks

    // Recharge settings
    'settings' => [
        'card' => [
            'min_amount' => 10000,
            'max_amount' => 500000,
            'processing_time' => '1-5 phút',
            'fee_percentage' => 0, // 0% fee
            'note' => 'Vui lòng nhập đúng thông tin thẻ để tránh mất tiền.'
        ]
    ],

    // Status codes
    'status_codes' => [
        'success' => 1,
        'processing' => 0,
        'failed - invalid' => -1,
        'failed - amount invalid'=> 2,
    ],

    // Status messages
    'status_messages' => [
        1 => 'Thành công',
        0 => 'Đang xử lý',
        -1 => 'Thất bại - Thẻ sai hoặc đã qua sử dụng',
        2 => 'Thất bại - Thẻ sai mệnh giá'
    ],

    
];