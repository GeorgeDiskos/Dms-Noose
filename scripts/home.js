document.addEventListener('DOMContentLoaded', function() {
    
    // Βήμα Α: Φορτώνουμε το Navbar Component
    fetch('./components/navbar.html')
        .then(response => response.text())
        .then(html => {
            document.getElementById('global-navbar').innerHTML = html;
            
            // Μόλις το navbar μπει επιτυχώς στη σελίδα, ελέγχουμε αν υπάρχει σύνδεση
            checkAuth();
        })
        .catch(err => console.error('Error loading navbar:', err));

    // Βήμα Β: Έλεγχος αν ο χρήστης είναι συνδεδεμένος
    function checkAuth() {
        fetch('./backend/check_session.php')
            .then(response => response.json())
            .then(data => {
                const authSection = document.getElementById('authSection');
                
                if (data.logged_in === true) {
                    // Αν είναι συνδεδεμένος, σβήνουμε το "Log In / Register" 
                    // και βάζουμε το Όνομα και το "Log Out"
                    authSection.innerHTML = `
                        <span class="user-welcome" style="color: #16dbf8; margin-right: 15px; font-weight: bold;">
                            Welcome, ${data.username}
                        </span>
                        <a href="#" id="logoutBtn" class="nav-btn" style="border: 1px solid #ff3333; color: #ff3333; text-decoration: none; padding: 8px 16px; border-radius: 4px;">
                            Log Out
                        </a>
                    `;

                    // Ενεργοποίηση του Log Out κουμπιού
                    document.getElementById('logoutBtn').addEventListener('click', function(e) {
                        e.preventDefault();
                        alert('Logging out...');
                        // Εδώ θα μπει η καταστροφή του session αργότερα
                    });
                }
            })
            .catch(err => console.error('Error checking session:', err));
    }
});