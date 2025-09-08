// Rok v patičce
document.getElementById("rok").textContent = new Date().getFullYear();
// Toggle menu pro mobilní verzi
const toggleBtn = document.querySelector(".toggle-btn");
const toggleBtnIcon = document.querySelector(".toggle-btn i");
const dropDownMenu = document.querySelector(".dropdown-menu");

function closeMenu() {
	dropDownMenu.classList.remove("open");
	toggleBtnIcon.className = "fa-solid fa-bars";
}
function toggleMenu() {
	const isOpen = dropDownMenu.classList.toggle("open");
	toggleBtnIcon.className = isOpen ? "fa-solid fa-xmark" : "fa-solid fa-bars";
}

toggleBtn.addEventListener("click", toggleMenu);
document.addEventListener("keydown", (e) => {
	if (e.key === "Escape") closeMenu();
});

// po kliknutí na odkaz v dropdownu zavřít
dropDownMenu
	.querySelectorAll("a")
	.forEach((a) => a.addEventListener("click", closeMenu));

// Galerie-------------------

const images = [
	"images/0.jpg",
	"images/20150620_150027.jpg",
	"images/20150919_122749.jpg",
	"images/20150919_122834.jpg",
	"images/20160325_142933.jpg",
	"images/20160510_174858.jpg",
	"images/20160909_181131.jpg",
	"images/20170506_144122(1).jpg",
	"images/20230322_204152.jpg",
	"images/ad68f10f-d5ef-4ee8-9275-18ca08c1e46c.jpg",
];

const gallery = document.getElementById("galerie");
let startIndex = 0;

function updateGallery() {
	gallery.innerHTML = "";
	for (let i = 0; i < 4; i++) {
		const imgIndex = (startIndex + i) % images.length;
		const img = document.createElement("img");
		img.src = images[imgIndex];
		img.alt = `Ukázka práce ${imgIndex + 1}`;
		img.loading = "lazy";
		gallery.appendChild(img);
	}
	startIndex = (startIndex + 1) % images.length;
}

updateGallery();
setInterval(updateGallery, 5000);

// Formulář

(function () {
	const form = document.getElementById("form-poptavka");
	const btn = document.getElementById("odeslat");
	const stav = document.getElementById("stav");

	// čas vykreslení – kontroluj na serveru, že submit přišel až po X sekundách
	document.getElementById("form-time").value = String(Date.now());

	form.addEventListener("submit", (e) => {
		if (!form.checkValidity()) {
			e.preventDefault();
			form.reportValidity();
			return;
		}
		// honeypot – musí zůstat prázdný
		const hp = form.querySelector('input[name="web"]');
		if (hp && hp.value.trim() !== "") {
			e.preventDefault();
			return;
		}
		// zamknout tlačítko, ať se neodešle víckrát
		btn.disabled = true;
		btn.style.opacity = 0.7;
		stav.textContent = "Odesílám…";
	});
})();

// csrf token ve formuláři

document.addEventListener("DOMContentLoaded", () => {
	fetch("/csrf_token.php")
		.then((response) => response.json())
		.then((data) => {
			const tokenInput = document.getElementById("csrf-token");
			if (tokenInput && data.csrf) {
				tokenInput.value = data.csrf;
			}

			const timeInput = document.getElementById("form-time");
			if (timeInput) {
				timeInput.value = Date.now();
			}
		});
});
