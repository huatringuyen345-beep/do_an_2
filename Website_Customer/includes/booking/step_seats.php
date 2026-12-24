<?php
$isTripBookable = $capacity > 0 && $seatInformation['trang_thai'] === 'mo_ban';
?>
<div class="book-sec" id="step-seats">
    <h2><span class="n">2</span> Chọn vị trí chỗ mong muốn</h2>
    <p class="hint" style="margin-top:-10px; margin-bottom:12px;">
        Chọn chuyến đã lên lịch rồi bấm “Cập nhật chuyến và sơ đồ ghế”. Bấm vào chỗ trống để chọn hoặc bỏ chọn; danh sách chỗ sẽ cập nhật ngay tại vị trí này.
    </p>

    <div class="seat-legend">
        <span><i></i> Chỗ còn trống</span>
        <span><i class="i-pick"></i> Chỗ bạn đang chọn</span>
        <span><i class="i-taken"></i> Chỗ đã có người đặt</span>
    </div>
    <div class="seat-selection-status" id="seatSelectionStatus" role="status" aria-live="polite">
        <strong>Đã chọn <?= count($selectedSeats) ?>/<?= (int)$requestedSeatCount ?> ghế</strong>
        <?php if (count($selectedSeats) < $requestedSeatCount): ?>
            <span>Còn cần chọn <?= $requestedSeatCount - count($selectedSeats) ?> ghế nữa.</span>
        <?php elseif ($requestedSeatCount > 0): ?>
            <span>Đã đủ số ghế theo số vé.</span>
        <?php endif; ?>
    </div>

    <?php if ($capacity < 1): ?>
        <p class="hint" role="status" style="margin-bottom:12px;">Chưa có chuyến mở bán còn chỗ cho ngày và loại xe đã chọn. Hãy chọn ngày khác hoặc đổi loại xe.</p>
    <?php elseif (!in_array($seatInformation['trang_thai'], ['mo_ban', 'het_cho'], true)): ?>
        <p class="hint" role="status" style="margin-bottom:12px;">Chuyến xe không còn mở bán.</p>
    <?php else: ?>
        <p class="hint" role="status" style="margin-bottom:12px;">
            Đã đặt <?= (int)$seatInformation['so_ghe_da_dat'] ?> / <?= $capacity ?> chỗ
            · Còn trống <?= (int)$seatInformation['so_ghe_con_trong'] ?> chỗ.
        </p>
    <?php endif; ?>

    <?php if ($seatDecks): ?>
        <div class="seatmap">
            <?php foreach ($seatDecks as $deck): ?>
                <div class="deck">
                    <h3><?= e($deck['title']) ?></h3>
                    <div class="deck-grid <?= e($deck['grid_class']) ?>">
                        <?php foreach ($deck['seats'] as $seat): ?>
                            <?php if (($seat['number'] - 1) % $deck['aisle_modulo'] === $deck['aisle_remainder']): ?>
                                <span class="gap" aria-hidden="true"></span>
                            <?php endif; ?>
                            <?php
                            $seatCode = $seat['code'];
                            $isSelected = in_array($seatCode, $selectedSeats, true);
                            $isTaken = in_array($seatCode, $bookedSeats, true);
                            $seatLimitReached = count($selectedSeats) >= $requestedSeatCount;
                            ?>
                            <button type="submit" class="seat<?= $isTaken ? ' is-taken' : '' ?>" name="toggle_seat" value="<?= e($seatCode) ?>"
                                aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                                aria-label="Chỗ <?= e($seatCode) ?><?= $isTaken ? ', đã có người đặt' : '' ?>"
                                <?= ($seatLimitReached && !$isSelected) ? ' data-seat-limit="1"' : '' ?>
                                <?= (!$isTripBookable || $isTaken || ($seatLimitReached && !$isSelected)) ? 'disabled' : '' ?>>
                                <?= (int)$seat['number'] ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="hint" id="seatRequirementHint" style="margin-top:12px;"<?= ($requestedSeatCount > 1 || count($selectedSeats) > $requestedSeatCount) ? '' : ' hidden' ?>>
        <?php if (count($selectedSeats) > $requestedSeatCount): ?>
            Bạn đang chọn <?= count($selectedSeats) ?> chỗ, nhiều hơn số vé (<?= (int)$requestedSeatCount ?>). Vui lòng bỏ bớt chỗ hoặc tăng số vé.
        <?php else: ?>
            Bạn dự định đi <?= (int)$requestedSeatCount ?> người, hãy chọn đủ <?= (int)$requestedSeatCount ?> chỗ (đã chọn <?= count($selectedSeats) ?>/<?= (int)$requestedSeatCount ?>).
        <?php endif; ?>
    </p>
</div>
