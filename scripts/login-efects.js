document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const globalMessage = document.getElementById('globalMessage');
    
    // Καθαρισμός προηγούμενων μηνυμάτων
    globalMessage.textContent = '';
    globalMessage.style.color = '';

    fetch('backend/logIn.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.status === 'success') {
            globalMessage.style.color = '#16dbf8'; // Neon Cyan για επιτυχία
            globalMessage.textContent = data.message;
            // Ανακατεύθυνση στο dashboard σου μετά από 2 δευτερόλεπτα
            setTimeout(() => { window.location.href = 'dashboard.php'; }, 2000);
        } else {
            globalMessage.style.color = '#ff3333'; // Cyber Red για σφάλμα
            globalMessage.textContent = data.message;
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
});
