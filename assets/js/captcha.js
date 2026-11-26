'use strict';

document.addEventListener('DOMContentLoaded', function () {

    const refreshButton = document.getElementById(
        'refresh-captcha'
    );

    const question = document.getElementById(
        'captcha-question'
    );

    const answer = document.getElementById(
        'captcha_answer'
    );

    const message = document.getElementById(
        'captcha-message'
    );

    // Stop if the page does not contain a CAPTCHA
    if (!refreshButton || !question || !answer || !message) {
        return;
    }

    // Display feedback safely
    function showMessage(text, type) {

        message.textContent = text;

        message.className = 'small mt-2';

        if (type === 'success') {
            message.classList.add('text-success');
        } else {
            message.classList.add('text-danger');
        }
    }

    // Refresh CAPTCHA using Ajax
    refreshButton.addEventListener('click', async function () {

        const url = refreshButton.dataset.url;

        const csrfToken = refreshButton.dataset.csrfToken;

        if (!url || !csrfToken) {

            showMessage(
                'Security configuration is missing.',
                'error'
            );

            return;
        }

        // Prevent repeated clicks
        refreshButton.disabled = true;

        refreshButton.textContent = 'Refreshing...';

        message.textContent = '';

        try {

            const formData = new URLSearchParams();

            formData.append('csrf_token', csrfToken);

            const response = await fetch(url, {

                method: 'POST',

                headers: {
                    'Content-Type':
                        'application/x-www-form-urlencoded',
                    'Accept': 'application/json'
                },

                credentials: 'same-origin',

                cache: 'no-store',

                body: formData.toString()
            });

            const data = await response.json();

            if (
                !response.ok ||
                data.success !== true ||
                typeof data.question !== 'string'
            ) {

                throw new Error(
                    data.message || 'Unable to refresh CAPTCHA.'
                );
            }

            // Update question without reloading the page
            question.textContent = data.question + ' = ?';

            // Remove previous answer
            answer.value = '';

            showMessage(
                'New security question generated.',
                'success'
            );

            answer.focus();

        } catch (error) {

            showMessage(
                'Refresh failed. Please try again.',
                'error'
            );

            console.error('CAPTCHA refresh failed:', error);

        } finally {

            // Restore the refresh button
            refreshButton.disabled = false;

            refreshButton.textContent = 'Refresh';
        }

    });

    // Allow numeric characters only
    answer.addEventListener('input', function () {

        answer.value = answer.value
            .replace(/[^0-9]/g, '')
            .slice(0, 3);

    });

});