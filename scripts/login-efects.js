// ── AUTOFILL CLEANSING ────────────────────────────────────────────────
// autocomplete="off"/"new-password" (see Log In.html) stops MOST autofill,
// but browsers still sometimes drop in a saved username/password after
// the fact -- notably on a back/forward-cache restore (pageshow with
// event.persisted), which is exactly how a just-logged-out user can land
// back on this page (see scripts/home.js's own pageshow guard on the
// PROTECTED pages -- this page isn't one of those, so it needs its own
// copy of the same idea, scoped to wiping the form instead of redirecting).
function resetLoginForm() {
    const form = document.getElementById('loginForm');
    if (form) form.reset();

    // Belt-and-braces: reset() only clears what the browser itself put
    // there as a "value" in the normal sense -- explicitly blanking both
    // fields covers the rest.
    const usernameField = document.getElementById('username');
    const passwordField = document.getElementById('password');
    if (usernameField) usernameField.value = '';
    if (passwordField) passwordField.value = '';
}

document.addEventListener('DOMContentLoaded', resetLoginForm);
window.addEventListener('pageshow', resetLoginForm);

// Autofill frequently lands AFTER DOMContentLoaded/pageshow have already
// fired (the browser fills fields once it's done its own async credential
// lookup) -- a single immediate reset can lose that race. One short,
// harmless follow-up catches it without any visible flicker to a real user
// typing at normal human speed.
document.addEventListener('DOMContentLoaded', () => setTimeout(resetLoginForm, 150));
window.addEventListener('pageshow', () => setTimeout(resetLoginForm, 150));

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