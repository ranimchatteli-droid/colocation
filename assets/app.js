// ============================================================
// PartaColoc - JavaScript (sans bibliothèque)
// 1. Validation des formulaires côté navigateur
// 2. Confirmation avant suppression
// 3. Filtre de la liste des dépenses
// 4. Équilibre : fetch vers l'API JSON + graphique SVG dessiné à la main
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    initValidation();
    initConfirmations();
    initFiltre();
    initEquilibre();
});

// ---------- Outils ----------

// 12500 millimes => "12,500 DT"
function enDinars(millimes) {
    return (millimes / 1000).toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' DT';
}

// ---------- 1. Validation côté navigateur ----------
// (le serveur revérifie TOUT : cette validation sert seulement au confort de l'utilisateur)

function messageErreur(champ) {
    const valeur = champ.value.trim();
    if (champ.required && valeur === '') {
        return 'Ce champ est obligatoire.';
    }
    if (champ.minLength > 0 && valeur.length < champ.minLength) {
        return 'Au moins ' + champ.minLength + ' caractères.';
    }
    if (champ.type === 'email' && valeur !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valeur)) {
        return 'Adresse email invalide.';
    }
    if (champ.hasAttribute('data-montant')) {
        const nombre = valeur.replace(',', '.');
        if (!/^\d{1,6}(\.\d{1,3})?$/.test(nombre) || parseFloat(nombre) <= 0) {
            return 'Montant positif, 3 décimales max (ex : 12.500).';
        }
    }
    const autre = champ.dataset.identiqueA;
    if (autre && valeur !== document.getElementById(autre).value) {
        return 'Les deux mots de passe ne sont pas identiques.';
    }
    return '';
}

function initValidation() {
    document.querySelectorAll('form[data-valider]').forEach((form) => {
        const champs = form.querySelectorAll('input:not([type=hidden]), select');

        const verifier = (champ) => {
            const message = messageErreur(champ);
            const zone = form.querySelector('[data-erreur-pour="' + champ.name + '"]');
            if (zone) zone.textContent = message;
            champ.setAttribute('aria-invalid', message ? 'true' : 'false');
            return message === '';
        };

        // On revérifie un champ dès que l'utilisateur le quitte.
        champs.forEach((champ) => champ.addEventListener('blur', () => verifier(champ)));

        form.addEventListener('submit', (event) => {
            let toutEstBon = true;
            champs.forEach((champ) => {
                if (!verifier(champ)) toutEstBon = false;
            });
            if (!toutEstBon) {
                event.preventDefault();   // on bloque l'envoi au serveur
                form.querySelector('[aria-invalid="true"]').focus();
            }
        });
    });
}

// ---------- 2. Confirmation avant suppression ----------

function initConfirmations() {
    document.querySelectorAll('form[data-confirmer]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!confirm(form.dataset.confirmer)) event.preventDefault();
        });
    });
}

// ---------- 3. Filtre des dépenses ----------

function initFiltre() {
    const champ = document.getElementById('filtre-depenses');
    const table = document.getElementById('table-depenses');
    if (!champ || !table) return;

    champ.addEventListener('input', () => {
        const recherche = champ.value.trim().toLowerCase();
        let visibles = 0;
        table.querySelectorAll('tbody tr').forEach((ligne) => {
            const correspond = ligne.textContent.toLowerCase().includes(recherche);
            ligne.hidden = !correspond;
            if (correspond) visibles++;
        });
        document.getElementById('aucun-resultat').hidden = visibles > 0;
    });
}

// ---------- 4. Équilibre (fetch + JSON + SVG) ----------

function initEquilibre() {
    const section = document.getElementById('equilibre');
    if (!section) return;

    const groupeId = Number(section.dataset.groupeId);
    const uid = Number(section.dataset.uid);

    // Demande au serveur les soldes et les virements, puis met la page à jour (sans recharger).
    async function charger() {
        try {
            const reponse = await fetch('index.php?page=api_soldes&id=' + groupeId);
            const donnees = await reponse.json();
            if (!reponse.ok) throw new Error(donnees.erreur);

            document.getElementById('total-groupe').textContent =
                'Total dépensé : ' + enDinars(donnees.total) + ' · ' + donnees.membres.length + ' membre(s)';
            dessinerGraphique(donnees.membres);
            afficherVirements(donnees.virements);
        } catch (erreur) {
            document.getElementById('total-groupe').textContent = 'Erreur : ' + erreur.message;
        }
    }

    function afficherVirements(virements) {
        const liste = document.getElementById('virements');
        liste.innerHTML = '';

        if (virements.length === 0) {
            const li = document.createElement('li');
            li.textContent = 'Tout le monde est quitte !';
            liste.appendChild(li);
            return;
        }

        virements.forEach((v) => {
            const li = document.createElement('li');
            // textContent (et pas innerHTML) : un nom contenant du HTML ne sera jamais exécuté.
            const texte = document.createElement('span');
            texte.textContent = v.de_nom + ' doit ' + enDinars(v.montant) + ' à ' + v.a_nom;
            li.appendChild(texte);

            // Seules les deux personnes concernées peuvent marquer le virement comme payé.
            if (uid === v.de || uid === v.a) {
                const bouton = document.createElement('button');
                bouton.type = 'button';
                bouton.className = 'bouton petit';
                bouton.textContent = 'Marquer comme payé';
                bouton.addEventListener('click', () => rembourser(v, bouton));
                li.appendChild(bouton);
            }
            liste.appendChild(li);
        });
    }

    // Envoie le remboursement au serveur en JSON (POST), puis recalcule.
    async function rembourser(v, bouton) {
        bouton.disabled = true;
        try {
            const reponse = await fetch('index.php?page=api_rembourser', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ groupe_id: groupeId, de: v.de, a: v.a, montant: v.montant }),
            });
            const donnees = await reponse.json();
            if (!reponse.ok) throw new Error(donnees.erreur);

            // Ajout dans l'historique, sans recharger la page.
            const li = document.createElement('li');
            li.textContent = v.de_nom + ' a remboursé ' + enDinars(v.montant) + ' à ' + v.a_nom;
            document.getElementById('historique').prepend(li);
            document.getElementById('aucun-remboursement').hidden = true;

            await charger();
        } catch (erreur) {
            alert('Impossible d\'enregistrer : ' + erreur.message);
            bouton.disabled = false;
        }
    }

    // Graphique en barres horizontales, centrées sur zéro, dessiné en SVG à la main.
    function dessinerGraphique(membres) {
        const NS = 'http://www.w3.org/2000/svg';
        const largeur = 600, hauteurLigne = 40, marge = 10;
        const zoneNom = 110;                                   // place pour les noms à gauche
        const zero = zoneNom + (largeur - zoneNom) / 2;        // position du 0
        const demiLargeur = (largeur - zoneNom) / 2 - 105;     // place pour une barre (+ texte du montant)
        const hauteur = membres.length * hauteurLigne + 2 * marge;

        // Le plus grand solde (en valeur absolue) prend toute la demi-largeur.
        const maxAbs = Math.max(1, ...membres.map((m) => Math.abs(m.solde)));

        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', '0 0 ' + largeur + ' ' + hauteur);
        svg.setAttribute('class', 'graphique-svg');

        const creer = (balise, attributs, texte) => {
            const el = document.createElementNS(NS, balise);
            for (const [cle, valeur] of Object.entries(attributs)) el.setAttribute(cle, valeur);
            if (texte !== undefined) el.textContent = texte;
            svg.appendChild(el);
            return el;
        };

        // Axe vertical du zéro
        creer('line', { x1: zero, y1: 0, x2: zero, y2: hauteur, class: 'axe' });

        membres.forEach((m, i) => {
            const y = marge + i * hauteurLigne;
            const longueur = (Math.abs(m.solde) / maxAbs) * demiLargeur;
            const positif = m.solde >= 0;
            const x = positif ? zero : zero - longueur;

            creer('text', { x: 0, y: y + 24, class: 'nom' }, m.nom);
            creer('rect', { x: x, y: y + 8, width: Math.max(longueur, 1), height: 22, rx: 4,
                            class: positif ? 'barre positive' : 'barre negative' });
            // Montant écrit au bout de la barre
            creer('text', {
                x: positif ? zero + longueur + 6 : zero - longueur - 6,
                y: y + 24,
                'text-anchor': positif ? 'start' : 'end',
                class: 'valeur',
            }, (positif ? '+' : '') + enDinars(m.solde));
        });

        const conteneur = document.getElementById('graphique');
        conteneur.innerHTML = '';
        conteneur.appendChild(svg);
    }

    document.getElementById('recalculer').addEventListener('click', charger);
    charger();
}
