document.querySelector("#createAccountBtn").addEventListener("click",function(e){
    e.preventDefault();

    const name = document.querySelector('input[name="username"]').value;
    const email = document.querySelector('input[name="email"]').value;
    const password = document.querySelector('input[name="password"]').value;
    const nameError = document.querySelector("#usernameError");
    const emailError = document.querySelector("#emailError");
    const passwordError = document.querySelector("#passwordError");
    const screen = document.querySelector("#screen");
    const confirmpassword = document.querySelector('input[name="confirmpassword"]').value;
    const confirmpasswordError = document.querySelector("#confirmpasswordError");
    const nameinputTag = document.querySelector('input[name="username"]');

    nameError.textContent = '';
    emailError.textContent = '';
    passwordError.textContent = '';
    screen.textContent = '';
    confirmpasswordError.textContent = '';

    if (name.length < 3) {
        nameError.textContent = "Username must have more than 3 characters";
        nameError.style.color = "red";
        return; 
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        emailError.textContent = "Please enter a valid email address.";
        emailError.style.color = "red";
        return;
    }

    if(password.length < 8){
        passwordError.textContent = "Password must have more than 8 characters";
        passwordError.style.color = "red";
        return;
    }

    const hasUppercase = /[A-ZΑ-Ω]/.test(password);// english capital chars
    if(!hasUppercase){
        passwordError.textContent = "Password must contains at least 1 capital character. ";
        passwordError.style.color = "red";
        return;
    }

    const hasNumbers = /[0-9]/.test(password);
    if(!hasNumbers){
        passwordError.textContent = "Password must contains at least 1 number. ";
        passwordError.style.color = "red";
        return;
    }

    const hasSymbols = /(.*[-!#$%&()\[\]].*){2,}/.test(password);
    if(!hasSymbols){
        passwordError.textContent = "Password must contains at least 2 of the following symbols: -!#$%&()[] ";
        passwordError.style.color = "red";
        return;
    }


    if(password !== confirmpassword){
        confirmpasswordError.style.color = "red";
        confirmpasswordError.textContent = "Passwords do not match";
        return;
    }

    const userData = {
        username: name,
        email: email,
        password: password
    };

    fetch('backend/newUser.php',{
        method: 'POST',
        headers:{
            'Content-Type':'application/json'
        },
        body: JSON.stringify(userData)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error("Network response was not ok");
        }
        return response.json();
    })
    .then(data => {
        
        if (data.status === 'success') {
            screen.textContent = "Account Created";
            screen.style.color = "green";
            document.querySelector('input[name="username"]').value = '';
            document.querySelector('input[name="email"]').value = '';
            document.querySelector('input[name="password"]').value = '';
            document.querySelector('input[name="confirmpassword"]').value = '';
        } else {
            if (data.message.includes("Username")) {
                nameError.textContent = data.message;
                nameError.style.color = "red";
            } else if (data.message.includes("Email")) {
                emailError.textContent = data.message;
                emailError.style.color = "red";
            } else {
                screen.textContent = "Error: " + data.message;
                screen.innerHTML.style.color = "#16dbf8";
            }
        }
    })
    .catch(error => {
        console.error("Fetch Error:", error);
    });
});