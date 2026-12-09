(function () {
    'use strict';

    var countElement = document.getElementById('activeCustomersVal');
    var hintElement = document.getElementById('activeCustomersHint');
    var requestPending = false;

    function updateActiveCustomers() {
        if (requestPending || document.visibilityState === 'hidden') return;
        requestPending = true;

        fetch('ActiveCustomers.php', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            cache: 'no-store',
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().then(function (payload) {
                if (!response.ok) throw new Error(payload.error || 'Không cập nhật được số khách.');
                return payload;
            });
        }).then(function (payload) {
            if (!Number.isSafeInteger(payload.count) || payload.count < 0) {
                throw new Error('Dữ liệu số khách không hợp lệ.');
            }

            if (countElement) {
                countElement.textContent = payload.count + ' khách';
                countElement.setAttribute('aria-label', payload.count + ' khách đang sử dụng');
            }
            if (hintElement) hintElement.textContent = 'Đăng nhập, hoạt động trong 5 phút qua';
        }).catch(function (error) {
            if (countElement) {
                countElement.textContent = '— khách';
                countElement.setAttribute('aria-label', 'Không cập nhật được số khách đang sử dụng');
            }
            if (hintElement) hintElement.textContent = 'Không cập nhật được số khách';
            console.error('Không cập nhật được số khách đang sử dụng:', error);
        }).finally(function () {
            requestPending = false;
        });
    }

    updateActiveCustomers();
    window.setInterval(updateActiveCustomers, 15000);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') updateActiveCustomers();
    });
})();
