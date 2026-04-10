const title = document.getElementById('title');
const img = document.getElementById('img');
let iok = true;

title.addEventListener('input', (event) => {
	if (title.value.length === 0) {
		document.getElementById("twarn").innerHTML = "The title can't be blank!";
	} else {
		document.getElementById("twarn").innerHTML = "";
	}
}
)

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
	const tok = title.value.length !== 0;
	gopost.disabled = !(tok && iok);
}

[title].forEach(element => {
  element.addEventListener('input', val);
});

img.addEventListener('change', val);
