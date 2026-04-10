const email = document.getElementById('email');
const username = document.getElementById('username');
const pass = document.getElementById('password');
const passtwo = document.getElementById('passtwo');
const img = document.getElementById('img');
const sgn = document.getElementById('sgn');
let iok = true;

email.addEventListener('input', (event) => {
	if (email.value.length < 5 || email.value.search("@") === -1) {
		if (email.value.length != 0) {
			document.getElementById("ewarn").innerHTML = "This is not a valid email!";
		} else {
			document.getElementById("ewarn").innerHTML = "";
		}
	} else {
		document.getElementById("ewarn").innerHTML = "";
	}
}
)

username.addEventListener('input', (event) => {
	if (username.value.length < 3) {
		if (username.value.length != 0) {
			document.getElementById("uwarn").innerHTML = "Username must be at least 3 characters long!";
		} else {
			document.getElementById("uwarn").innerHTML = "";
		}
	} else {
		document.getElementById("uwarn").innerHTML = "";
	}
}
)

pass.addEventListener('input', (event) => {
	if (pass.value.length < 8) {
		if (pass.value.length != 0) {
			document.getElementById("pwarn").innerHTML = "Password must be at least 8 characters long!";
		} else {
			document.getElementById("pwarn").innerHTML = "";
		}
	} else {
		document.getElementById("pwarn").innerHTML = "";
	}
}
)

passtwo.addEventListener('input', (event) => {
	if (pass.value != passtwo.value) {
		if (passtwo.value.length != 0) {
			document.getElementById("ptarn").innerHTML = "Passwords do not match!";
		} else {
			document.getElementById("ptarn").innerHTML = "";
		}
	} else {
		document.getElementById("ptarn").innerHTML = "";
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
	const eok = email.value.length >= 5 && email.value.search("@") != -1;
	const uok = username.value.length >= 3;
	const pok = pass.value.length >= 8;
	const tok = pass.value == passtwo.value;
	sgn.disabled = !(eok && uok && pok && tok && iok);
}

[email, username, pass, passtwo].forEach(element => {
  element.addEventListener('input', val);
});

img.addEventListener('change', val);
