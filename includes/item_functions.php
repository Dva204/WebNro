<?php
/**
 * Add item(s) to player's items_bag
 *
 * DB structure for each item slot:
 *   [itemId, quantity, "[\"[optionId,param]\"]", timestamp_ms]
 *
 * Empty slot:
 *   [-1, 0, "[]", timestamp_ms]
 *
 * Default option when none provided: [73, 0]
 */

/**
 * Build options encoded string for DB storage
 * If no options → default to [[73,0]]
 *
 * @param array $options [['id'=>73,'param'=>0], ...]
 * @return string  e.g. "[\"[73,0]\",\"[95,5]\"]"
 */
function buildOptionsEncoded(array $options): string
{
    if (empty($options)) {
        // Default option
        return json_encode(['[73,0]'], JSON_UNESCAPED_UNICODE);
    }

    $option_strings = [];
    foreach ($options as $opt) {
        if (isset($opt['id']) && isset($opt['param'])) {
            $option_strings[] = '[' . intval($opt['id']) . ',' . intval($opt['param']) . ']';
        }
    }

    // If all options were invalid, still use default
    if (empty($option_strings)) {
        return json_encode(['[73,0]'], JSON_UNESCAPED_UNICODE);
    }

    return json_encode($option_strings, JSON_UNESCAPED_UNICODE);
}

/**
 * Add a single item to player's items_bag.
 * Fills empty slots [-1,...] first before appending.
 *
 * @param object $CVH
 * @param int    $player_id
 * @param int    $item_id
 * @param int    $quantity
 * @param array  $options   [['id'=>73,'param'=>0], ...] — empty = default [73,0]
 * @return array ['success'=>bool, 'message'=>string, 'item'=>array|null]
 */
function addItemToPlayerBag($CVH, $player_id, $item_id, $quantity = 1, $options = [])
{
    $conn = $CVH->connect_db();

    try {
        $player_id = intval($player_id);
        $item_id   = intval($item_id);
        $quantity  = intval($quantity);

        if ($player_id <= 0) throw new Exception('Player ID không hợp lệ');
        if ($item_id   <= 0) throw new Exception('Item ID không hợp lệ');
        if ($quantity < 1 || $quantity > 100000000) throw new Exception('Số lượng phải từ 1-100000000');

        // Load current bag
        $stmt = mysqli_prepare($conn, "SELECT items_bag FROM player WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $player_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) == 0) throw new Exception('Không tìm thấy player');

        $row       = mysqli_fetch_assoc($result);
        $items_bag = json_decode($row['items_bag'], true);
        if (!is_array($items_bag)) $items_bag = [];

        $timestamp_ms    = round(microtime(true) * 1000);
        $options_encoded = buildOptionsEncoded($options);

        // New item slot
        $new_slot = [$item_id, $quantity, $options_encoded, $timestamp_ms];

        // Try to fill an empty slot [-1, ...] first
        $filled = false;
        foreach ($items_bag as $i => $slot) {
            if (is_array($slot) && isset($slot[0]) && intval($slot[0]) === -1) {
                $items_bag[$i] = $new_slot;
                $filled = true;
                break;
            }
        }

        // No empty slot found → append
        if (!$filled) {
            $items_bag[] = $new_slot;
        }

        // Save back
        $new_json = json_encode(array_values($items_bag), JSON_UNESCAPED_UNICODE);
        $stmt = mysqli_prepare($conn, "UPDATE player SET items_bag = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $new_json, $player_id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Lỗi cập nhật database: ' . mysqli_error($conn));
        }

        return [
            'success' => true,
            'message' => "Đã thêm {$quantity} item(s) vào túi đồ thành công" . ($filled ? ' (vào slot trống)' : ' (append)'),
            'item'    => [
                'item_id'     => $item_id,
                'quantity'    => $quantity,
                'options'     => $options_encoded,
                'temp_id'     => $timestamp_ms,
                'create_time' => $timestamp_ms,
                'filled_empty_slot' => $filled,
            ]
        ];

    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage(), 'item' => null];
    } finally {
        if (isset($conn)) mysqli_close($conn);
    }
}

/**
 * Add MULTIPLE different items to player's bag in one DB read/write.
 * Fills empty slots first, then appends remaining.
 *
 * @param object $CVH
 * @param int    $player_id
 * @param array  $items  [
 *                   ['item_id'=>457, 'quantity'=>1, 'options'=>[['id'=>73,'param'=>0]]],
 *                   ['item_id'=>1997,'quantity'=>5, 'options'=>[]],  // empty → default [73,0]
 *               ]
 * @return array ['success'=>bool, 'message'=>string, 'items_added'=>int, 'details'=>array]
 */
function addMultipleItemsToPlayerBag($CVH, $player_id, $items)
{
    $conn = $CVH->connect_db();

    try {
        $player_id = intval($player_id);
        if ($player_id <= 0) throw new Exception('Player ID không hợp lệ');
        if (!is_array($items) || empty($items)) throw new Exception('Danh sách items không hợp lệ');

        // Load current bag once
        $stmt = mysqli_prepare($conn, "SELECT items_bag FROM player WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $player_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) == 0) throw new Exception('Không tìm thấy player');

        $row       = mysqli_fetch_assoc($result);
        $items_bag = json_decode($row['items_bag'], true);
        if (!is_array($items_bag)) $items_bag = [];

        $total_added = 0;
        $details     = [];
        $base_ts     = round(microtime(true) * 1000);

        foreach ($items as $idx => $item) {
            $item_id  = intval($item['item_id']  ?? 0);
            $quantity = intval($item['quantity']  ?? 1);
            $options  = $item['options'] ?? [];

            if ($item_id <= 0)  continue;
            $quantity = max(1, min(100000000, $quantity));

            $options_encoded = buildOptionsEncoded($options);
            $timestamp_ms    = $base_ts + $idx; // unique per slot

            $new_slot = [$item_id, $quantity, $options_encoded, $timestamp_ms];

            // Fill empty slot [-1, ...] if available
            $filled = false;
            foreach ($items_bag as $i => $slot) {
                if (is_array($slot) && isset($slot[0]) && intval($slot[0]) === -1) {
                    $items_bag[$i] = $new_slot;
                    $filled = true;
                    break;
                }
            }
            if (!$filled) {
                $items_bag[] = $new_slot;
            }

            $total_added++;
            $details[] = [
                'item_id'           => $item_id,
                'quantity'          => $quantity,
                'options'           => $options_encoded,
                'temp_id'           => $timestamp_ms,
                'filled_empty_slot' => $filled,
            ];
        }

        if ($total_added === 0) throw new Exception('Không có item hợp lệ nào để thêm');

        // Save once
        $new_json = json_encode(array_values($items_bag), JSON_UNESCAPED_UNICODE);
        $stmt = mysqli_prepare($conn, "UPDATE player SET items_bag = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $new_json, $player_id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Lỗi cập nhật database: ' . mysqli_error($conn));
        }

        return [
            'success'     => true,
            'message'     => "Đã thêm {$total_added} loại item vào túi đồ thành công",
            'items_added' => $total_added,
            'details'     => $details,
        ];

    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage(), 'items_added' => 0, 'details' => []];
    } finally {
        if (isset($conn)) mysqli_close($conn);
    }
}
?>