const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            if (type === 'text') {
                eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
            } else {
                eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            }
        });

        // Show Alert Function
        function showAlert(type, title, message) {
            const alert = document.getElementById('alert');
            const alertTitle = document.getElementById('alertTitle');
            const alertMessage = document.getElementById('alertMessage');
            const alertIcon = alert.querySelector('.alert-icon');

            alert.className = 'alert ' + type + ' show';
            alertIcon.className = 'alert-icon ' + type;
            alertTitle.textContent = title;
            alertMessage.textContent = message;

            if (type === 'success') {
                alertIcon.innerHTML = `
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                `;
            } else {
                alertIcon.innerHTML = `
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                `;
            }

            setTimeout(() => {
                alert.classList.remove('show');
            }, 3000);
        }

        // Form Submit Handler
        const loginForm = document.getElementById('loginForm');
        
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const remember = document.getElementById('remember').checked;

            // Validasi sederhana
            if (!email || !password) {
                showAlert('error', 'Error', 'Email dan password harus diisi!');
                return;
            }

            if (password.length < 6) {
                showAlert('error', 'Error', 'Password minimal 6 karakter!');
                return;
            }

            // Simulasi login berhasil
            console.log('Login Data:', {
                email: email,
                password: password,
                remember: remember
            });

            showAlert('success', 'Berhasil!', 'Login berhasil. Mengalihkan...');

            // Simulasi redirect setelah 2 detik
            setTimeout(() => {
                // window.location.href = 'dashboard.html';
                console.log('Redirect ke dashboard...');
            }, 2000);
        });

        // Animasi saat halaman dimuat
        window.addEventListener('load', function() {
            document.querySelector('.login-container').style.opacity = '0';
            setTimeout(() => {
                document.querySelector('.login-container').style.transition = 'opacity 0.3s ease';
                document.querySelector('.login-container').style.opacity = '1';
            }, 100);
        });