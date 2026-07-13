document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const globalMessage = document.getElementById('globalMessage');
    
    // Καθαρισμός προηγούμενων μηνυμάτων
    globalMessage.textContent = '';
    globalMessage.style.color = '';

    // 1. Μαζεύουμε τις τιμές απευθείας από τα inputs
    const usernameInput = document.getElementById('username').value;
    const passwordInput = document.getElementById('password').value;

    // 2. Δημιουργούμε το credentials object
    const credentials = {
        username: usernameInput,
        password: passwordInput
    };

    // 3. Αποστολή με Fetch ως JSON string
    fetch('backend/logIn.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json' // Ενημερώνουμε τον server ότι στέλνουμε JSON
        },
        body: JSON.stringify(credentials) // Μετατροπή του object σε string
    })
    .then(response => response.json())
    .then(data => {
        if(data.status === 'success') {
            globalMessage.style.color = '#16dbf8'; // Neon Cyan
            globalMessage.textContent = data.message;
            globalMessage.style.paddingTop = '20px';
            
            // Ανακατεύθυνση μετά από 2 δευτερόλεπτα
            setTimeout(() => { 
                window.location.href = 'index.html'; 
            }, 2000);
            
        } else {
            globalMessage.style.color = '#ff3333'; // Cyber Red
            globalMessage.textContent = data.message;
            globalMessage.style.paddingTop = '20px';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        globalMessage.style.color = '#ff3333';
        globalMessage.textContent = 'Critical connection error. Transmission failed.';
        globalMessage.style.paddingTop = '20px';
    });
});