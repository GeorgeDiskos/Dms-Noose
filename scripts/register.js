

document.querySelector("#createAccount").addEventListener("click",function(){
    const name = document.querySelector('input[name="username"]').value;
    const email = document.querySelector('input[name="email"]').value;
    const password = document.querySelector('input[name="password"]').value;
    const nameError = document.querySelector("#usernameError");
    const emailError = document.querySelector("#emailError");
    const passwordError = document.querySelector("#passwordError");

    nameError.textContent = '';
    emailError.textContent = '';
    passwordError.textContent = '';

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

    const hasUppercase = /[A-Z]/.test(password);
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

    






})