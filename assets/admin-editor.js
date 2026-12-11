/* Éditeur HTML léger pour les champs .adm-editor (actus, émissions) :
   barre d'outils + zone contenteditable synchronisée avec le textarea caché. */
(function () {
	var TOOLS = [
		{ label: 'B', cmd: 'bold', title: 'Gras' },
		{ label: 'I', cmd: 'italic', title: 'Italique' },
		{ label: 'U', cmd: 'underline', title: 'Souligné' },
		{ label: 'S', cmd: 'strikeThrough', title: 'Barré' },
		{ label: 'H2', cmd: 'formatBlock', arg: 'h2', title: 'Titre 2' },
		{ label: 'H3', cmd: 'formatBlock', arg: 'h3', title: 'Titre 3' },
		{ label: '¶', cmd: 'formatBlock', arg: 'p', title: 'Paragraphe' },
		{ label: '• Liste', cmd: 'insertUnorderedList', title: 'Liste à puces' },
		{ label: '1. Liste', cmd: 'insertOrderedList', title: 'Liste numérotée' },
		{ label: '❝', cmd: 'formatBlock', arg: 'blockquote', title: 'Citation' },
		{ label: '🔗', cmd: 'createLink', title: 'Lien', prompt: 'URL du lien :' },
		{ label: '⟲', cmd: 'removeFormat', title: 'Effacer le formatage' }
	];

	function makeEditor(textarea) {
		if (!textarea.form) { return; }
		var wrap = document.createElement('div');
		wrap.className = 'adm-editor';
		var bar = document.createElement('div');
		bar.className = 'adm-editor__bar';
		TOOLS.forEach(function (t) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'adm-editor__btn';
			b.textContent = t.label;
			b.title = t.title;
			b.addEventListener('click', function () {
				ed.focus();
				var arg = t.arg || null;
				if (t.prompt) {
					var url = window.prompt(t.prompt, 'https://');
					if (!url) { return; }
					arg = url;
				}
				document.execCommand(t.cmd, false, arg);
				sync();
			});
			bar.appendChild(b);
		});
		var ed = document.createElement('div');
		ed.className = 'adm-editor__area';
		ed.contentEditable = 'true';
		ed.innerHTML = textarea.value;
		function sync() { textarea.value = ed.innerHTML; }
		ed.addEventListener('input', sync);
		textarea.form.addEventListener('submit', sync);
		textarea.style.display = 'none';
		wrap.appendChild(bar);
		wrap.appendChild(ed);
		textarea.parentNode.insertBefore(wrap, textarea);
	}

	document.querySelectorAll('textarea.adm-editor').forEach(makeEditor);
})();
