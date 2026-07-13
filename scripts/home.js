document.addEventListener('DOMContentLoaded', function() {
    // Παίρνουμε τα references από το DOM
    const audio = document.getElementById('cyberAudio');
    const playBtn = document.getElementById('playBtn');
    const pauseBtn = document.getElementById('pauseBtn');
    const volumeSlider = document.getElementById('volumeSlider');

    // 1. Λειτουργία Play
    playBtn.addEventListener('click', function() {
        audio.play().then(() => {
            console.log("Audio started playing...");
        }).catch(error => {
            console.error("Playback failed. Check if file path is correct:", error);
        });
    });

    // 2. Λειτουργία Pause
    pauseBtn.addEventListener('click', function() {
        audio.pause();
        console.log("Audio paused.");
    });

    // 3. Έλεγχος Έντασης (Volume)
    volumeSlider.addEventListener('input', function() {
        audio.volume = this.value;
    });
});