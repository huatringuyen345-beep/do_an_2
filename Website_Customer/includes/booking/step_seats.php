<?php
$isTripBookable = $capacity > 0 && $seatInformation['trang_thai'] === 'mo_ban';
?>
<div class="book-sec">
    <h2><span class="n">2</span> Chọn vị trí chỗ mong muốn</h2>
    <p class="hint" style="margin-top:-10px; margin-bottom:12px;">
        Chọn chuyến đã lên lịch rồi bấm “Cập nhật chuyến và sơ đồ ghế”. Bấm vào chỗ trống để chọn hoặc bỏ chọn; mỗi thao tác sẽ tải lại trang.
    </p>

    <div class="seat-legend">
        <span><i></i> Chỗ còn trống</span>
        <span><i class="i-pick"></i> Chỗ bạn đang chọn</span>
        <span><i class="i-taken"></i> Chỗ đã có người đặt</span>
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
                            ?>
                            <button type="submit" class="seat" name="toggle_seat" value="<?= e($seatCode) ?>"
                                aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                                aria-label="Chỗ <?= e($seatCode) ?><?= $isTaken ? ', đã có người đặt' : '' ?>"
                                <?= (!$isTripBookable || $isTaken) ? 'disabled' : '' ?>>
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
