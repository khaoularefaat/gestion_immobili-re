function showNotification(message, type = 'success') {
    const container = document.getElementById('notificationContainer');
    const notification = document.createElement('div');
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-circle',
        info: 'fa-info-circle'
    };
    
    const titles = {
        success: 'Succès',
        error: 'Erreur',
        warning: 'Attention',
        info: 'Information'
    };
    
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-icon">
            <i class="fas ${icons[type]}"></i>
        </div>
        <div class="notification-content">
            <div class="notification-title">${titles[type]}</div>
            <div class="notification-message">${message}</div>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    container.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('hide');
        setTimeout(() => {
            notification.remove();
        }, 400);
    }, 4000);
}

function closeNotification(btn) {
    const notification = btn.closest('.notification');
    notification.classList.add('hide');
    setTimeout(() => {
        notification.remove();
    }, 400);
}

let confirmCallback = null;

function confirmDelete(event, url, message) {
    event.preventDefault();
    
    const modal = document.getElementById('confirmModal');
    const messageEl = document.getElementById('confirmMessage');
    const confirmBtn = document.getElementById('confirmBtn');
    
    messageEl.textContent = message;
    modal.classList.add('show');
    
    confirmCallback = function() {
        window.location.href = url;
    };
    
    confirmBtn.onclick = confirmCallback;
}

function closeConfirmModal() {
    const modal = document.getElementById('confirmModal');
    modal.classList.remove('show');
    confirmCallback = null;
}

document.getElementById('confirmModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeConfirmModal();
    }
});

// js select
document.addEventListener('DOMContentLoaded', function() {
    const selectSelected = document.querySelector('.select-selected');
    const selectItems = document.querySelector('.select-items');
    const items = selectItems.querySelectorAll('div');

    selectSelected.addEventListener('click', function() {
        selectItems.classList.toggle('select-hide');
    });

    items.forEach(item => {
        item.addEventListener('click', function() {
            selectSelected.textContent = this.textContent;
            selectItems.classList.add('select-hide');
            
            window.location.href = this.getAttribute('data-value');
        });
    });
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.custom-select')) {
            selectItems.classList.add('select-hide');
        }
    });
});