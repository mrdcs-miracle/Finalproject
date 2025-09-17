

document.addEventListener("DOMContentLoaded", function () {
    const regBtn = document.getElementById("reg-btn");
    const username = document.getElementById("username");
    const contact = document.getElementById("contact");
    const email = document.getElementById("email");
    const password = document.getElementById("password");

    
    const userError = document.getElementById("usernameerror");
    const contactError = document.getElementById("contacterro");
    const emailError = document.getElementById("emailerror");
    const passError = document.getElementById("passerror");

    regBtn.addEventListener("click", function () {
        let isValid = true;

        
        userError.textContent = "";
        contactError.textContent = "";
        emailError.textContent = "";
        passError.textContent = "";

        
        if (username.value.trim() === "") {
            userError.textContent = "Username is required";
            isValid = false;
        }

        
        if (!/^[0-9]{10}$/.test(contact.value.trim())) {
            contactError.textContent = "Enter valid 10-digit contact";
            isValid = false;
        }

    
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
            emailError.textContent = "Enter valid email";
            isValid = false;
        }

        
        if (password.value.length < 6) {
            passError.textContent = "Password must be at least 6 characters";
            isValid = false;
        }

    
        if (isValid) {
            window.location.href = "log.html";
        }
    });
});




