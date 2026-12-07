// Signup: make sure both passwords match before submitting
const signupForm = document.getElementById("signup-form");

if (signupForm) {
    signupForm.addEventListener("submit", function (event) {
        const password = document.getElementById("password").value;
        const confirmPassword = document.getElementById("confirm").value;
        const errorBox = document.getElementById("form-error");

        if (password !== confirmPassword) {
            event.preventDefault();
            errorBox.textContent = "Passwords do not match.";
        }
    });
}

// Signup: check username availability with AJAX (fetch + async/await)
const usernameInput = document.getElementById("username");
const usernameStatus = document.getElementById("username-status");

if (usernameInput && usernameStatus) {
    let timer;

    usernameInput.addEventListener("input", function () {
        clearTimeout(timer);
        const value = usernameInput.value.trim();

        if (value === "") {
            usernameStatus.textContent = "";
            return;
        }

        // Wait 400 ms after the user stops typing before asking the server
        timer = setTimeout(async function () {
            try {
                const response = await fetch("check_username.php?username=" + encodeURIComponent(value));
                const data = await response.json();
                usernameStatus.textContent = data.message;
                usernameStatus.className = data.available ? "status ok" : "status bad";
            } catch (err) {
                usernameStatus.textContent = "";
            }
        }, 400);
    });
}

// Dashboard chart (chartLabels and chartValues are set by PHP on dashboard.php)
const chartCanvas = document.getElementById("spending-chart");

if (chartCanvas) {
    new Chart(chartCanvas, {
        type: "doughnut",
        data: {
            labels: chartLabels,
            datasets: [{
                data: chartValues,
                backgroundColor: ["#336699", "#e67e22", "#2e7d32", "#8e44ad", "#95a5a6", "#c0392b", "#16a085", "#f1c40f", "#34495e"]
            }]
        }
    });
}