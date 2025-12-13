// Modal Functions
function openModal() {
    document.getElementById('roomModal').classList.add('active');
    document.getElementById('modalTitle').textContent = 'Add New Room';
    document.getElementById('room_id').value = '0';
    document.getElementById('room_number').value = '';
    document.getElementById('room_type').value = '';
    document.getElementById('price_per_night').value = '';
    document.getElementById('capacity').value = '';
    document.getElementById('status').value = 'Available';
    document.getElementById('description').value = '';
    document.getElementById('amenities').value = '';
}

function closeModal() {
    document.getElementById('roomModal').classList.remove('active');
}

function editRoom(room) {
    document.getElementById('roomModal').classList.add('active');
    document.getElementById('modalTitle').textContent = 'Edit Room';
    document.getElementById('room_id').value = room.id;
    document.getElementById('room_number').value = room.room_number;
    document.getElementById('room_type').value = room.room_type;
    document.getElementById('price_per_night').value = room.price_per_night;
    document.getElementById('capacity').value = room.capacity;
    document.getElementById('status').value = room.status;
    document.getElementById('description').value = room.description || '';
    document.getElementById('amenities').value = room.amenities || '';
}

// Delete confirmation modal functions
function openDeleteModal(roomId, roomNumber) {
    document.getElementById('deleteModal').classList.add('active');
    document.getElementById('deleteRoomNumber').textContent = roomNumber;
    document.getElementById('confirmDeleteBtn').onclick = function() {
        window.location.href = '?delete=' + roomId;
    };
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

// Close modal when clicking outside
window.onclick = function (event) {
    const roomModal = document.getElementById('roomModal');
    const deleteModal = document.getElementById('deleteModal');
    
    if (event.target === roomModal) {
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