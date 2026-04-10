const img = document.getElementById('img');
let iok = true;

img.addEventListener('change', () => {
    const file = img.files[0];
    if (file) {
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            document.getElementById("iwarn").innerHTML = "Only JPGs and PNGs can be uploaded here!";
            iok = false;
        } else {
            document.getElementById("iwarn").innerHTML = "";
            iok = true;
        }
    } else {
        document.getElementById("iwarn").innerHTML = "";
        iok = true;
    }
	val();
});

function val() {
	sgn.disabled = iok;
}

img.addEventListener('change', val);
