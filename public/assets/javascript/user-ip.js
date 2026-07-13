document.addEventListener("DOMContentLoaded", function () {
    fetch('https://api.ipify.org?format=json')
        .then(response => response.json())
        .then(data => {
            document.getElementById('user-ip').textContent = data.ip;
        })
        .catch(error => {
            console.error('Error fetching IP:', error);
            document.getElementById('user-ip').textContent = 'Unable to retrieve IP';
        });
});