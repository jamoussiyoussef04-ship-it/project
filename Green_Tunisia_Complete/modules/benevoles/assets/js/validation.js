// =====================================================================
// Validation JavaScript des formulaires du module Gestion des benevoles
// Les memes regles sont verifiees cote serveur en PHP (models/Benevole.php).
// Les messages s'affichent avec les classes Bootstrap du template
// (is-invalid et invalid-feedback).
// =====================================================================

// Expressions regulieres (identiques a celles du PHP)
var REGEX_NOM = /^[\p{L}][\p{L}\s'\-]{1,49}$/u;
var REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
var REGEX_TELEPHONE = /^[2-9][0-9]{7}$/;

// Affiche un message d'erreur sous un champ
function afficherErreur(champ, message) {
    effacerErreur(champ);
    champ.classList.add('is-invalid');
    var div = document.createElement('div');
    div.className = 'invalid-feedback d-block';
    div.textContent = message;
    champ.parentElement.appendChild(div);
}

// Retire le message d'erreur d'un champ (y compris celui affiche par PHP)
function effacerErreur(champ) {
    champ.classList.remove('is-invalid');
    var anciens = champ.parentElement.querySelectorAll('.invalid-feedback');
    for (var i = 0; i < anciens.length; i++) {
        anciens[i].remove();
    }
}

// Verifie un champ avec une fonction qui retourne un message (ou '' si correct)
function verifierChamp(champ, regle) {
    if (!champ) {
        return true;
    }
    var message = regle(champ.value);
    if (message !== '') {
        afficherErreur(champ, message);
        return false;
    }
    effacerErreur(champ);
    return true;
}

/* ---------- Regles de validation ---------- */

function regleNom(libelle) {
    return function (valeur) {
        valeur = valeur.trim();
        if (valeur === '') return 'Le ' + libelle + ' est obligatoire.';
        if (!REGEX_NOM.test(valeur)) return 'Le ' + libelle + ' doit contenir entre 2 et 50 lettres.';
        return '';
    };
}

function regleEmail(valeur) {
    valeur = valeur.trim();
    if (valeur === '') return "L'adresse e-mail est obligatoire.";
    if (!REGEX_EMAIL.test(valeur) || valeur.length > 150) return "L'adresse e-mail n'est pas valide.";
    return '';
}

function regleTelephone(valeur) {
    valeur = valeur.replace(/\s+/g, '');
    if (valeur === '') return 'Le téléphone est obligatoire.';
    if (!REGEX_TELEPHONE.test(valeur)) return 'Le téléphone doit contenir 8 chiffres (ex : 20123456).';
    return '';
}

function regleMotDePasse(valeur) {
    if (valeur === '') return 'Le mot de passe est obligatoire.';
    if (valeur.length < 8 || !/[A-Za-z]/.test(valeur) || !/[0-9]/.test(valeur)) {
        return 'Le mot de passe doit contenir au moins 8 caractères, dont une lettre et un chiffre.';
    }
    return '';
}

/* ---------- Validation de chaque type de formulaire ---------- */

// Formulaire benevole : inscription, profil, ajout et modification (back office)
function validerFormulaireBenevole(form) {
    var mdpObligatoire = form.getAttribute('data-mdp-obligatoire') === '1';
    var valide = true;

    valide = verifierChamp(form.elements['prenom'], regleNom('prénom')) && valide;
    valide = verifierChamp(form.elements['nom'], regleNom('nom')) && valide;
    valide = verifierChamp(form.elements['email'], regleEmail) && valide;
    valide = verifierChamp(form.elements['telephone'], regleTelephone) && valide;

    var mdp = form.elements['mot_de_passe'];
    var confirmation = form.elements['confirmation'];
    // En modification, le mot de passe est verifie seulement s'il est rempli
    if (mdpObligatoire || mdp.value !== '') {
        var mdpOk = verifierChamp(mdp, regleMotDePasse);
        valide = mdpOk && valide;
        if (mdpOk) {
            valide = verifierChamp(confirmation, function (valeur) {
                return valeur !== mdp.value ? 'Les deux mots de passe ne correspondent pas.' : '';
            }) && valide;
        } else {
            effacerErreur(confirmation);
        }
    } else {
        effacerErreur(mdp);
        effacerErreur(confirmation);
    }
    return valide;
}

// Formulaire de connexion
function validerFormulaireConnexion(form) {
    var valide = verifierChamp(form.elements['email'], regleEmail);
    valide = verifierChamp(form.elements['mot_de_passe'], function (valeur) {
        return valeur === '' ? 'Le mot de passe est obligatoire.' : '';
    }) && valide;
    return valide;
}

// Formulaire de participation : les listes deroulantes presentes doivent etre choisies
function validerFormulaireParticipation(form) {
    var valide = true;
    var benevole = form.elements['id_benevole'];
    if (benevole && benevole.tagName === 'SELECT') {
        valide = verifierChamp(benevole, function (valeur) {
            return valeur === '' ? 'Veuillez choisir un bénévole.' : '';
        }) && valide;
    }
    valide = verifierChamp(form.elements['id_campagne'], function (valeur) {
        return valeur === '' ? 'Veuillez choisir une campagne.' : '';
    }) && valide;
    return valide;
}

/* ---------- Branchement sur les formulaires de la page ---------- */

document.addEventListener('DOMContentLoaded', function () {
    var formulaires = document.querySelectorAll('form[data-validation]');

    formulaires.forEach(function (form) {
        var type = form.getAttribute('data-validation');

        form.addEventListener('submit', function (event) {
            var valide = true;
            if (type === 'benevole') valide = validerFormulaireBenevole(form);
            if (type === 'connexion') valide = validerFormulaireConnexion(form);
            if (type === 'participation') valide = validerFormulaireParticipation(form);

            // Si une erreur existe, le formulaire n'est pas envoye au serveur
            if (!valide) {
                event.preventDefault();
            }
        });
    });
});
