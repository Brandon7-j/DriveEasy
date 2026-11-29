document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form');
    if (!form) return;

    const isRegister = window.location.pathname.toLowerCase().includes('register')
        || Boolean(form.querySelector('input[name="full_name"], input[name="confirm_password"]'));

    const nameInput     = form.querySelector('input[name="full_name"], input[name="name"]');
    const emailInput    = form.querySelector('input[type="email"], input[name="email"]');
    const phoneInput    = form.querySelector('input[name="phone"]');
    const pwdInput      = form.querySelector('input[name="password"]') || form.querySelector('input[type="password"]');
    const confirmInput  = form.querySelector('input[name="confirm_password"]');
    const termsInput    = form.querySelector('input[name="agree_terms"]');
    const rememberInput = form.querySelector('input[name="remember_email"]');
    const submitBtn     = form.querySelector('button[type="submit"]');

    // Restore remembered email on login page (never stores password)
    if (!isRegister && emailInput && rememberInput) {
        try {
            const savedEmail = localStorage.getItem('driveeasy_saved_email');
            if (savedEmail && !emailInput.value.trim()) {
                emailInput.value = savedEmail;
                rememberInput.checked = true;
            }
        } catch (e) {}
    }

    // Attach Show/Hide toggle to all password fields
    form.querySelectorAll('input[type="password"]').forEach(function (input) {
        if (input.dataset.toggleAttached === '1') return;
        input.dataset.toggleAttached = '1';

        let host = input.parentElement;
        if (!host || !host.classList.contains('de-input-wrap')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'de-input-wrap';
            wrapper.style.position = 'relative';
            wrapper.style.display = 'flex';
            wrapper.style.alignItems = 'center';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.appendChild(input);
            host = wrapper;
        }

        input.style.paddingRight = '60px';

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = 'Show';
        btn.setAttribute('aria-label', 'Toggle password visibility');
        btn.style.position = 'absolute';
        btn.style.right = '10px';
        btn.style.background = 'transparent';
        btn.style.border = 'none';
        btn.style.color = '#0f294a';
        btn.style.fontWeight = '700';
        btn.style.fontSize = '0.8rem';
        btn.style.cursor = 'pointer';
        btn.style.padding = '4px 6px';

        btn.addEventListener('click', function () {
            const hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            btn.textContent = hidden ? 'Hide' : 'Show';
        });

        host.appendChild(btn);
    });

    function getErrorEl(input) {
        if (!input) return null;
        const existing = form.querySelector('[data-error-for="' + input.name + '"]');
        if (existing) return existing;

        const container = input.closest('.de-input-wrap') || input;
        let el = container.nextElementSibling;
        if (!el || !el.classList.contains('de-field-error')) {
            el = document.createElement('small');
            el.className = 'de-field-error';
            el.style.color = '#b91c1c';
            el.style.fontSize = '0.8rem';
            el.style.fontWeight = '600';
            el.style.marginTop = '5px';
            container.insertAdjacentElement('afterend', el);
        }
        return el;
    }

    function setFieldResult(input, ok, message) {
        if (!input) return ok;
        const errEl = getErrorEl(input);
        const wrap = input.closest('.de-input-wrap');
        const checkIcon = wrap ? wrap.querySelector('.de-status-icon') : null;

        if (ok) {
            input.classList.remove('is-invalid');
            input.classList.add('is-valid');
            if (!wrap) input.style.borderColor = '#16a34a';
            if (checkIcon) checkIcon.classList.add('ok');
            if (errEl) {
                errEl.textContent = '';
                errEl.classList.remove('visible');
                errEl.style.display = 'none';
            }
        } else {
            input.classList.remove('is-valid');
            input.classList.add('is-invalid');
            if (!wrap) input.style.borderColor = '#dc2626';
            if (checkIcon) checkIcon.classList.remove('ok');
            if (errEl) {
                errEl.textContent = message;
                errEl.classList.add('visible');
                errEl.style.display = 'block';
            }
        }
        return ok;
    }

    function hasSequentialDigits(digits, runLen) {
        const asc = '0123456789';
        const desc = '9876543210';
        for (let i = 0; i <= digits.length - runLen; i++) {
            const slice = digits.slice(i, i + runLen);
            if (asc.includes(slice) || desc.includes(slice)) return true;
        }
        return false;
    }

    function validateName() {
        if (!isRegister || !nameInput) return true;
        const val = nameInput.value.trim().replace(/\s+/g, ' ');
        if (!val) return setFieldResult(nameInput, false, 'Full name is required.');
        if (!/^[A-Za-z]+(?:[\s'-][A-Za-z]+)*$/.test(val)) {
            return setFieldResult(nameInput, false, 'Use letters only (no numbers or symbols).');
        }
        if (/(.)\1{2,}/i.test(val.replace(/\s+/g, ''))) {
            return setFieldResult(nameInput, false, 'Enter a real name (avoid repeated letters).');
        }
        const words = val.split(' ');
        if (words.length < 2 || words[0].length < 2 || words[1].length < 2) {
            return setFieldResult(nameInput, false, 'Enter both first and last name (2+ letters each).');
        }
        if (val.length > 60) {
            return setFieldResult(nameInput, false, 'Full name must be 60 characters or fewer.');
        }
        return setFieldResult(nameInput, true, '');
    }

    function validateEmail() {
        if (!emailInput) return true;
        const val = emailInput.value.trim().toLowerCase();
        if (!val) return setFieldResult(emailInput, false, 'Email address is required.');
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) {
            return setFieldResult(emailInput, false, 'Enter a valid email address (e.g. name@example.com).');
        }
        const localPart = val.split('@')[0] || '';
        if (localPart.length < 2 || /(.)\1{4,}/i.test(localPart)) {
            return setFieldResult(emailInput, false, 'Enter a genuine email address (avoid repeated characters).');
        }
        return setFieldResult(emailInput, true, '');
    }

    function validatePhone() {
        if (!isRegister || !phoneInput) return true;
        const raw = phoneInput.value.trim();
        if (!raw) return setFieldResult(phoneInput, false, 'Phone number is required.');
        if (!/^\+?[\d\s\-()]+$/.test(raw)) {
            return setFieldResult(phoneInput, false, 'Use digits, spaces, or + only.');
        }

        const clean = raw.replace(/[\s\-()]+/g, '');
        const digits = clean.replace(/\D/g, '');

        if (/(\d)\1{6,}/.test(digits) || hasSequentialDigits(digits, 6)) {
            return setFieldResult(phoneInput, false, 'Enter a real phone number (no sequential/repeated digits).');
        }

        const validKeLocal = /^(07\d{8}|01[01]\d{7})$/.test(clean);
        const validKeIntl  = /^\+?254(7\d{8}|1[01]\d{7})$/.test(clean);
        const validOther   = /^\+(?!254)[1-9]\d{9,14}$/.test(clean);

        if (!validKeLocal && !validKeIntl && !validOther) {
            return setFieldResult(phoneInput, false, 'Use valid Kenyan format (0712 845 920 or +254 712 845 920).');
        }
        return setFieldResult(phoneInput, true, '');
    }

    function updatePasswordUI(val) {
        const counter = document.getElementById('pwdCounter');
        const bar     = document.getElementById('pwdMeterBar');
        const chipLen = document.getElementById('chipLen');
        const chipLet = document.getElementById('chipLetter');
        const chipNum = document.getElementById('chipNum');

        if (counter) counter.textContent = val.length + '/8';

        const okLen = val.length >= 6 && val.length <= 8;
        const okLet = /[A-Za-z]/.test(val);
        const okNum = /\d/.test(val);
        const noRep = !/(.)\1{3,}/.test(val);

        if (chipLen) chipLen.classList.toggle('met', okLen);
        if (chipLet) chipLet.classList.toggle('met', okLet);
        if (chipNum) chipNum.classList.toggle('met', okNum);

        if (bar) {
            let score = 0;
            if (val.length > 0) score += 20;
            if (okLen) score += 30;
            if (okLet) score += 25;
            if (okNum) score += 25;
            if (!noRep && val.length >= 4) score = Math.min(score, 35);
            bar.style.width = score + '%';
            bar.style.backgroundColor = score >= 100 ? '#16a34a' : (score >= 55 ? '#f59e0b' : '#dc2626');
        }
    }

    function validatePassword() {
        if (!pwdInput) return true;
        const val = pwdInput.value;
        if (isRegister) updatePasswordUI(val);

        if (!val) return setFieldResult(pwdInput, false, 'Password is required.');
        if (/\s/.test(val)) return setFieldResult(pwdInput, false, 'Password cannot contain spaces.');

        if (isRegister) {
            if (val.length < 6 || val.length > 8) {
                return setFieldResult(pwdInput, false, 'Password must be 6–8 characters.');
            }
            if (!/[A-Za-z]/.test(val) || !/\d/.test(val)) {
                return setFieldResult(pwdInput, false, 'Include at least one letter and one number.');
            }
            if (/(.)\1{3,}/.test(val)) {
                return setFieldResult(pwdInput, false, 'Avoid repeating the same character 4+ times.');
            }
        } else {
            if (val.length < 6) {
                return setFieldResult(pwdInput, false, 'Password must be at least 6 characters.');
            }
        }
        return setFieldResult(pwdInput, true, '');
    }

    function validateConfirmPassword() {
        if (!isRegister || !confirmInput || !pwdInput) return true;
        const val = confirmInput.value;
        if (!val) return setFieldResult(confirmInput, false, 'Please confirm your password.');
        if (val !== pwdInput.value) return setFieldResult(confirmInput, false, 'Passwords do not match.');
        return setFieldResult(confirmInput, true, '');
    }

    function validateTerms() {
        if (!isRegister || !termsInput) return true;
        const errEl = form.querySelector('[data-error-for="agree_terms"]');
        if (!termsInput.checked) {
            if (errEl) {
                errEl.textContent = 'Please agree to the rental guidelines to continue.';
                errEl.classList.add('visible');
                errEl.style.display = 'block';
            }
            return false;
        }
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.remove('visible');
            errEl.style.display = 'none';
        }
        return true;
    }

    // Live listeners
    if (nameInput) {
        nameInput.addEventListener('input', validateName);
        nameInput.addEventListener('blur', function () {
            if (validateName()) {
                nameInput.value = nameInput.value.trim().replace(/\s+/g, ' ')
                    .replace(/\b\w/g, function (c) { return c.toUpperCase(); });
            }
        });
    }
    if (emailInput) {
        emailInput.addEventListener('input', validateEmail);
        emailInput.addEventListener('blur', validateEmail);
    }
    if (phoneInput) {
        phoneInput.addEventListener('input', validatePhone);
        phoneInput.addEventListener('blur', validatePhone);
    }
    if (pwdInput) {
        pwdInput.addEventListener('input', function () {
            validatePassword();
            if (confirmInput && confirmInput.value.length > 0) validateConfirmPassword();
        });
        pwdInput.addEventListener('blur', validatePassword);
    }
    if (confirmInput) {
        confirmInput.addEventListener('input', validateConfirmPassword);
        confirmInput.addEventListener('blur', validateConfirmPassword);
    }
    if (termsInput) {
        termsInput.addEventListener('change', validateTerms);
    }

    form.addEventListener('submit', function (e) {
        const okName  = validateName();
        const okEmail = validateEmail();
        const okPhone = validatePhone();
        const okPwd   = validatePassword();
        const okConf  = validateConfirmPassword();
        const okTerms = validateTerms();

        if (!okName || !okEmail || !okPhone || !okPwd || !okConf || !okTerms) {
            e.preventDefault();
            const firstBad = [
                !okName && nameInput,
                !okEmail && emailInput,
                !okPhone && phoneInput,
                !okPwd && pwdInput,
                !okConf && confirmInput,
                !okTerms && termsInput
            ].find(Boolean);
            if (firstBad) firstBad.focus();
            return;
        }

        if (!isRegister && emailInput && rememberInput) {
            try {
                if (rememberInput.checked) {
                    localStorage.setItem('driveeasy_saved_email', emailInput.value.trim().toLowerCase());
                } else {
                    localStorage.removeItem('driveeasy_saved_email');
                }
            } catch (err) {}
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = isRegister ? 'Creating Account...' : 'Signing In...';
        }
    });
});