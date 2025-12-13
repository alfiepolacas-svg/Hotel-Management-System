// Modal Functions
function openModal() {
    document.getElementById('reservationModal').classList.add('active');
    document.getElementById('modalTitle').textContent = 'New Reservation';
    document.getElementById('reservation_id').value = '0';
    document.getElementById('guest_id').value = '';
    document.getElementById('room_id').value = '';
    document.getElementById('check_in_date').value = '';
    document.getElementById('check_out_date').value = '';
    document.getElementById('number_of_guests').value = '';
    document.getElementById('total_amount').value = '';
    document.getElementById('status').value = 'Pending';
    document.getElementById('special_requests').value = '';
    
    // Set minimum date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('check_in_date').min = today;
    document.getElementById('check_out_date').min = today;
}

function closeModal() {
    document.getElementById('reservationModal').classList.remove('active');
}

function editReservation(reservation) {
    document.getElementById('reservationModal').classList.add('active');
    document.getElementById('modalTitle').textContent = 'Edit Reservation';
    document.getElementById('reservation_id').value = reservation.id;
    document.getElementById('guest_id').value = reservation.guest_id;
    document.getElementById('room_id').value = reservation.room_id;
    document.getElementById('check_in_date').value = reservation.check_in_date;
    document.getElementById('check_out_date').value = reservation.check_out_date;
    document.getElementById('number_of_guests').value = reservation.number_of_guests;
    document.getElementById('total_amount').value = reservation.total_amount;
    document.getElementById('status').value = reservation.status;
    document.getElementById('special_requests').value = reservation.special_requests || '';
}

// Delete confirmation modal functions
function openDeleteModal(reservationId, guestName) {
    document.getElementById('deleteModal').classList.add('active');
    document.getElementById('deleteGuestName').textContent = guestName;
    document.getElementById('confirmDeleteBtn').onclick = function() {
        window.location.href = '?delete=' + reservationId;
    };
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

// Calculate total amount based on room price and stay duration
function updateTotalAmount() {
    const roomSelect = document.getElementById('room_id');
    const checkInDate = document.getElementById('check_in_date').value;
    const checkOutDate = document.getElementById('check_out_date').value;
    const totalAmountInput = document.getElementById('total_amount');
    
    if (roomSelect.value && checkInDate && checkOutDate) {
        const selectedOption = roomSelect.options[roomSelect.selectedIndex];
        const pricePerNight = parseFloat(selectedOption.getAttribute('data-price'));
        
        const checkIn = new Date(checkInDate);
        const checkOut = new Date(checkOutDate);
        const timeDiff = checkOut.getTime() - checkIn.getTime();
        const nights = Math.ceil(timeDiff / (1000 * 3600 * 24));
        
        if (nights > 0) {
            const totalAmount = pricePerNight * nights;
            totalAmountInput.value = totalAmount.toFixed(2);
        } else {
            totalAmountInput.value = '0.00';
        }
    }
}

// Update check-out minimum date when check-in changes
document.getElementById('check_in_date')?.addEventListener('change', function() {
    const checkInDate = this.value;
    const checkOutInput = document.getElementById('check_out_date');
    
    if (checkInDate) {
        const minCheckOut = new Date(checkInDate);
        minCheckOut.setDate(minCheckOut.getDate() + 1);
        checkOutInput.min = minCheckOut.toISOString().split('T')[0];
        
        // Reset check-out if it's before new minimum
        if (checkOutInput.value && checkOutInput.value <= checkInDate) {
            checkOutInput.value = '';
        }
    }
});

// Close modal when clicking outside
window.onclick = function (event) {
    const reservationModal = document.getElementById('reservationModal');
    const deleteModal = document.getElementById('deleteModal');
    
    if (event.target === reservationModal) {
        closeModal();
    }
    if (event.target === deleteModal) {
        closeDeleteModal();
    }
}

// Auto-hide success/error messages after 5 seconds
setTimeout(function () {
    const successMsg = document.querySelector('.success');
    const errorMsg = document.querySelector('.error');
    if (successMsg) successMsg.style.display = 'none';
    if (errorMsg) errorMsg.style.display = 'none';
}, 5000);