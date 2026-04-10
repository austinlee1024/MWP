const title = document.getElementById('title');

title.addEventListener('input', (event) => {
	if (title.value.length === 0) {
		document.getElementById("twarn").innerHTML = "The title can't be blank!";
	} else {
		document.getElementById("twarn").innerHTML = "";
	}
}
)
function val() {
	const tok = title.value.length !== 0;
	gopost.disabled = !tok;
}

[title].forEach(element => {
  element.addEventListener('input', val);
});
