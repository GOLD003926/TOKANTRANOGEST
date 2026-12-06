#!/usr/bin/env python3
import random
from datetime import date, timedelta, datetime

random.seed(42)

PASSWORD = "$2y$10$.vXNBqZkOEMfXMMO3AAHxeVQqrqonfv776aSBxvUm2NfJqpUypLC2"
TODAY = date(2026, 12, 6)
START = date(2024, 12, 1)  # ~2 years
END = TODAY

FAMILIES = [
    ("Rakoto", "Ar", 2, 2, [("Ravaka Rakoto","ravaka.rakoto@demo.local","parent_principal","1985-03-12"),("Miora Rakoto","miora.rakoto@demo.local","coparent","1987-07-25"),("Tiana Rakoto","tiana.rakoto@demo.local","ado","2009-05-10"),("Koto Rakoto","koto.rakoto@demo.local","enfant","2014-11-02")]),
    ("Rasoa", "Ar", 1, 2, [("Hery Rasoa","hery.rasoa@demo.local","parent_principal","1982-01-20"),("Noro Rasoa","noro.rasoa@demo.local","ado","2008-09-14"),("Lala Rasoa","lala.rasoa@demo.local","enfant","2015-02-28")]),
    ("Andrianina", "Ar", 2, 1, [("Fanja Andrianina","fanja.andrianina@demo.local","parent_principal","1988-06-03"),("Tovo Andrianina","tovo.andrianina@demo.local","coparent","1986-12-19"),("Mamy Andrianina","mamy.andrianina@demo.local","ado","2010-04-07")]),
    ("Randria", "Ar", 2, 3, [("Solo Randria","solo.randria@demo.local","parent_principal","1980-08-11"),("Bodo Randria","bodo.randria@demo.local","coparent","1983-10-30"),("Naina Randria","naina.randria@demo.local","ado","2007-01-15"),("Sariaka Randria","sariaka.randria@demo.local","enfant","2013-06-22"),("Toky Randria","toky.randria@demo.local","enfant","2017-09-09")]),
    ("Rabe", "Ar", 1, 1, [("Voahirana Rabe","voahirana.rabe@demo.local","parent_principal","1990-02-14"),("Aina Rabe","aina.rabe@demo.local","ado","2011-08-05")]),
    ("Razafy", "Ar", 2, 2, [("Mahery Razafy","mahery.razafy@demo.local","parent_principal","1984-04-18"),("Soa Razafy","soa.razafy@demo.local","coparent","1985-11-27"),("Fetra Razafy","fetra.razafy@demo.local","ado","2009-12-01"),("Anja Razafy","anja.razafy@demo.local","enfant","2016-03-16")]),
    ("Rakotomalala", "Ar", 1, 2, [("Lanto Rakotomalala","lanto.rakotomalala@demo.local","parent_principal","1979-05-09"),("Diary Rakotomalala","diary.rakotomalala@demo.local","ado","2008-07-21"),("Mihaja Rakotomalala","mihaja.rakotomalala@demo.local","enfant","2014-01-30")]),
    ("Andriamasinoro", "Ar", 2, 1, [("Tahina Andriamasinoro","tahina.andriamasinoro@demo.local","parent_principal","1986-09-23"),("Nomena Andriamasinoro","nomena.andriamasinoro@demo.local","coparent","1989-02-02"),("Hasina Andriamasinoro","hasina.andriamasinoro@demo.local","enfant","2015-10-12")]),
    ("Raharison", "Ar", 1, 3, [("Malala Raharison","malala.raharison@demo.local","parent_principal","1983-07-07"),("Ny Aina Raharison","nyaina.raharison@demo.local","ado","2007-03-03"),("Fanilo Raharison","fanilo.raharison@demo.local","ado","2010-06-18"),("Mendrika Raharison","mendrika.raharison@demo.local","enfant","2016-12-25")]),
    ("Randrianarisoa", "Ar", 2, 2, [("Rija Randrianarisoa","rija.randrianarisoa@demo.local","parent_principal","1981-11-11"),("Hanitra Randrianarisoa","hanitra.randrianarisoa@demo.local","coparent","1984-08-08"),("Onja Randrianarisoa","onja.randrianarisoa@demo.local","ado","2009-02-17"),("Ialy Randrianarisoa","ialy.randrianarisoa@demo.local","enfant","2013-05-29")]),
]

ROLE_ID = {"admin":1,"parent_principal":2,"coparent":3,"ado":4,"enfant":5}

ENVELOPES = [
    ("Courses", 450000), ("Logement", 900000), ("Transport", 200000), ("Santé", 150000),
    ("Éducation", 180000), ("Loisirs", 120000), ("Épargne", 250000), ("Communication", 80000),
]

EXTRA_CATS = [("Salaire","entree"),("Freelance","entree"),("Vente","entree"),("Restauration","sortie"),("Vêtements","sortie"),("Maison","sortie")]

# default category ids from seed (see database/seed.sql)
# 1 Salaire entree, 2 Argent de poche entree, 3 Autre revenu entree,
# 4 Alimentation sortie, 5 Santé sortie, 6 Logement sortie, 7 Transport sortie,
# 8 Loisirs sortie, 9 Vacances sortie, 10 Scolarité sortie
DEFAULT_CATS = {
    "sortie": [4,5,6,7,8,9,10],
    "entree": [1,2,3],
}
CAT_SALAIRE = 1
CAT_ARGENT_POCHE = 2
CAT_AUTRE_REVENU = 3
CAT_ALIMENTATION = 4
CAT_SANTE = 5
CAT_LOGEMENT = 6
CAT_TRANSPORT = 7
CAT_LOISIRS = 8
CAT_VACANCES = 9
CAT_SCOLARITE = 10

GOUTS_ITEMS = [
    ("Riz","aime"),("Poulet","aime"),("Poisson","aime"),("Légumes","aime"),("Mangue","aime"),
    ("Banane","aime"),("Tomate","pas_aime"),("Aubergine","pas_aime"),("Piment","pas_aime"),
    ("Lait","aime"),("Fromage","pas_aime"),("Arachide","allergie"),("Crevette","allergie"),
    ("Chocolat","aime"),("Soda","aime"),("Haricots","aime"),("Carotte","aime"),("Oeuf","aime"),
]

COURSE_ITEMS = ["Riz 5kg","Huile 1L","Sucre 1kg","Sel","Savon","Lait","Oeufs","Tomates","Oignons","Poulet","Pommes de terre","Banane","Pâtes","Dentifrice","Lessive"]

MOTIFS = ["Fournitures scolaires","Sortie avec amis","Recharge téléphone","Livre","Transport scolaire","Anniversaire ami","Snack","Casque audio","Cahiers","Jeu"]

DESCRIPTIONS_SORTIE = {
    "Courses": ["Courses supermarché","Marché du quartier","Achat légumes","Courses semaine","Boucherie"],
    "Logement": ["Loyer mensuel","Facture électricité","Facture eau","Réparation maison","Gaz"],
    "Transport": ["Taxi-be","Carburant","Réparation vélo","Transport école","Bus"],
    "Santé": ["Pharmacie","Consultation médecin","Médicaments","Dentiste","Analyse laboratoire"],
    "Éducation": ["Fournitures scolaires","Frais de scolarité","Cours particuliers","Livres scolaires","Uniforme"],
    "Loisirs": ["Sortie famille","Cinéma","Jeu","Anniversaire","Sport"],
    "Épargne": ["Dépôt épargne","Épargne mensuelle"],
    "Communication": ["Forfait internet","Crédit téléphone","Forfait mobile"],
}

def sql_str(v):
    if v is None:
        return "NULL"
    s = str(v).replace("'", "''")
    return f"'{s}'"

def money(lo, hi):
    return round(random.uniform(lo, hi), 2)

def dt(d):
    return d.strftime("%Y-%m-%d")

def dtt(dtime):
    return dtime.strftime("%Y-%m-%d %H:%M:%S")

out = []
w = out.append
w("PRAGMA foreign_keys=OFF;")
w("BEGIN TRANSACTION;")

user_id = 100
foyer_id = 100
membre_id = 100
cat_id = 100
env_id = 100
tx_id = 1000
demande_id = 100
gout_id = 100
course_id = 100

# map role code to id
w("-- Données de démonstration générées")

for fi, (fam_name, devise, nb_adultes, nb_enfants, members) in enumerate(FAMILIES, start=1):
    fid = foyer_id; foyer_id += 1
    w(f"INSERT INTO foyers (id, nom, devise, nb_adultes, nb_enfants, created_at, updated_at) VALUES ({fid}, {sql_str('Famille '+fam_name)}, {sql_str(devise)}, {nb_adultes}, {nb_enfants}, '2024-12-01 08:00:00', '2026-12-01 08:00:00');")

    family_user_ids = []
    family_membres = [] # (membre_id, user_id, role, name)
    parent_user_id = None

    for nom, email, role, dob in members:
        uid = user_id; user_id += 1
        rid = ROLE_ID[role]
        w(f"INSERT INTO users (id, nom, email, password, role_id, actif, created_at, updated_at) VALUES ({uid}, {sql_str(nom)}, {sql_str(email)}, {sql_str(PASSWORD)}, {rid}, 1, '2024-12-01 08:00:00', '2026-12-01 08:00:00');")
        mid = membre_id; membre_id += 1
        w(f"INSERT INTO membres (id, user_id, foyer_id, date_naissance, created_at, updated_at) VALUES ({mid}, {uid}, {fid}, {sql_str(dob)}, '2024-12-01 08:00:00', '2026-12-01 08:00:00');")
        family_user_ids.append(uid)
        family_membres.append((mid, uid, role, nom))
        if role == 'parent_principal':
            parent_user_id = uid

    # extra categories for some families
    family_extra_cats = {} # (nom,type)->id
    for cname, ctype in EXTRA_CATS:
        if random.random() < 0.5:
            cid = cat_id; cat_id += 1
            w(f"INSERT INTO categories (id, foyer_id, nom, type, created_at, updated_at) VALUES ({cid}, {fid}, {sql_str(cname)}, {sql_str(ctype)}, '2024-12-01 08:00:00', '2024-12-01 08:00:00');")
            family_extra_cats[(cname,ctype)] = cid

    # envelopes
    envs = [] # (id, nom, budget)
    for ename, budget in ENVELOPES:
        # small variation per family
        b = round(budget * random.uniform(0.7, 1.4), 2)
        eid = env_id; env_id += 1
        w(f"INSERT INTO enveloppes (id, foyer_id, nom, budget_prevu, created_at, updated_at) VALUES ({eid}, {fid}, {sql_str(ename)}, {b}, '2024-12-01 08:00:00', '2024-12-01 08:00:00');")
        envs.append((eid, ename, b))

    # helper to pick category
    def pick_cat(etype, env_name=None):
        # prefer defaults
        if etype == 'entree':
            if env_name == 'Épargne':
                return CAT_AUTRE_REVENU
            return random.choice(DEFAULT_CATS['entree'])
        # sortie
        mapping = {
            'Courses': CAT_ALIMENTATION,
            'Logement': CAT_LOGEMENT,
            'Transport': CAT_TRANSPORT,
            'Santé': CAT_SANTE,
            'Éducation': CAT_SCOLARITE,
            'Loisirs': CAT_LOISIRS,
            'Épargne': CAT_AUTRE_REVENU,  # not used as sortie usually
            'Communication': CAT_LOGEMENT, # closest default
        }
        base = mapping.get(env_name, CAT_ALIMENTATION)
        # sometimes use extra category
        if env_name == 'Courses' and ('Restauration','sortie') in family_extra_cats and random.random() < 0.15:
            return family_extra_cats[('Restauration','sortie')]
        if env_name == 'Loisirs' and ('Maison','sortie') in family_extra_cats and random.random() < 0.1:
            return family_extra_cats[('Maison','sortie')]
        if env_name == 'Éducation' and ('Vêtements','sortie') in family_extra_cats and random.random() < 0.1:
            return family_extra_cats[('Vêtements','sortie')]
        return base

    # transactions over 2 years
    # Monthly income (salary) for parent
    d = date(2024, 12, 1)
    month_count = 0
    while d <= END:
        month_count += 1
        # salary on 1st-5th
        payday = date(d.year, d.month, min(3 + (fi % 3), 28))
        if START <= payday <= END:
            amount = round(random.uniform(900000, 2200000), 2)
            tid = tx_id; tx_id += 1
            w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'entree', {amount}, 'mensuelle', {sql_str('Salaire mensuel')}, {sql_str(dt(payday))}, NULL, {CAT_SALAIRE}, NULL, {parent_user_id}, NULL, {sql_str(dt(payday)+' 08:00:00')}, {sql_str(dt(payday)+' 08:00:00')});")
            # distribute to envelopes (entrees)
            for eid, ename, b in envs:
                if ename == 'Épargne' and random.random() < 0.2:
                    continue
                alloc = round(b * random.uniform(0.7, 1.0), 2)
                tid = tx_id; tx_id += 1
                w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'entree', {alloc}, 'mensuelle', {sql_str('Allocation '+ename)}, {sql_str(dt(payday))}, {eid}, {pick_cat('entree',ename)}, NULL, {parent_user_id}, NULL, {sql_str(dt(payday)+' 08:10:00')}, {sql_str(dt(payday)+' 08:10:00')});")

        # occasional extra income
        if random.random() < 0.25:
            extra_day = date(d.year, d.month, min(15 + (fi%10), 28))
            if START <= extra_day <= END:
                tid = tx_id; tx_id += 1
                amt = round(random.uniform(50000, 400000), 2)
                cat = CAT_AUTRE_REVENU if random.random() < 0.5 else CAT_SALAIRE
                desc = 'Prime' if cat==CAT_SALAIRE else 'Cadeau reçu'
                w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'entree', {amt}, 'ponctuelle', {sql_str(desc)}, {sql_str(dt(extra_day))}, NULL, {cat}, NULL, {parent_user_id}, NULL, {sql_str(dt(extra_day)+' 12:00:00')}, {sql_str(dt(extra_day)+' 12:00:00')});")

        # monthly fixed expenses
        for eid, ename, b in envs:
            if ename in ('Logement','Communication','Éducation','Épargne'):
                day = min(5 + (hash(ename)%20), 28)
                edate = date(d.year, d.month, day)
                if START <= edate <= END:
                    amt = round(b * random.uniform(0.6, 1.05), 2)
                    if amt > 0:
                        tid = tx_id; tx_id += 1
                        desc = random.choice(DESCRIPTIONS_SORTIE.get(ename, [ename]))
                        freq = 'mensuelle'
                        w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'sortie', {amt}, {sql_str(freq)}, {sql_str(desc)}, {sql_str(dt(edate))}, {eid}, {pick_cat('sortie',ename)}, NULL, {parent_user_id}, NULL, {sql_str(dt(edate)+' 09:00:00')}, {sql_str(dt(edate)+' 09:00:00')});")

        # weekly/daily variable expenses for the month
        for week in range(4):
            for eid, ename, b in envs:
                if ename in ('Courses','Transport','Loisirs','Santé','Communication','Éducation'):
                    chance = 0.9 if ename=='Courses' else 0.65 if ename in ('Transport','Loisirs') else 0.35
                    if random.random() < chance:
                        day = min(1 + week*7 + random.randint(0,6), 28)
                        edate = date(d.year, d.month, day)
                        if START <= edate <= END:
                            if ename == 'Courses':
                                amt = round(random.uniform(5000, 90000), 2)
                            elif ename == 'Transport':
                                amt = round(random.uniform(2000, 25000), 2)
                            elif ename == 'Loisirs':
                                amt = round(random.uniform(2000, 50000), 2)
                            elif ename == 'Communication':
                                amt = round(random.uniform(1000, 15000), 2)
                            elif ename == 'Éducation':
                                amt = round(random.uniform(2000, 30000), 2)
                            else:
                                amt = round(random.uniform(3000, 80000), 2)
                            tid = tx_id; tx_id += 1
                            desc = random.choice(DESCRIPTIONS_SORTIE.get(ename, [ename]))
                            freq = 'hebdomadaire' if ename in ('Courses','Transport') and random.random()<0.3 else 'ponctuelle'
                            w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'sortie', {amt}, {sql_str(freq)}, {sql_str(desc)}, {sql_str(dt(edate))}, {eid}, {pick_cat('sortie',ename)}, NULL, {parent_user_id}, NULL, {sql_str(dt(edate)+' 18:00:00')}, {sql_str(dt(edate)+' 18:00:00')});")
            # extra small daily purchases for realism
            for _ in range(2):
                eid, ename, b = random.choice(envs)
                day = min(1 + week*7 + random.randint(0,6), 28)
                edate = date(d.year, d.month, day)
                if START <= edate <= END and random.random() < 0.6:
                    amt = round(random.uniform(500, 20000), 2)
                    tid = tx_id; tx_id += 1
                    desc = random.choice(DESCRIPTIONS_SORTIE.get(ename, [ename, 'Achat divers']))
                    w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'sortie', {amt}, 'ponctuelle', {sql_str(desc)}, {sql_str(dt(edate))}, {eid}, {pick_cat('sortie',ename)}, NULL, {parent_user_id}, NULL, {sql_str(dt(edate)+' 12:30:00')}, {sql_str(dt(edate)+' 12:30:00')});")

        # next month
        if d.month == 12:
            d = date(d.year+1, 1, 1)
        else:
            d = date(d.year, d.month+1, 1)

    # pocket money + demandes for kids
    kids = [(mid, uid, role, name) for (mid, uid, role, name) in family_membres if role in ('ado','enfant')]
    for (mid, uid, role, name) in kids:
        # monthly pocket money income
        d = date(2024,12,1)
        while d <= END:
            day = min(5,28)
            edate = date(d.year,d.month,day)
            if START <= edate <= END:
                amt = round(random.uniform(20000, 60000),2) if role=='ado' else round(random.uniform(10000,30000),2)
                tid = tx_id; tx_id += 1
                w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'entree', {amt}, 'mensuelle', {sql_str('Argent de poche')}, {sql_str(dt(edate))}, NULL, {CAT_ARGENT_POCHE}, {mid}, {parent_user_id}, NULL, {sql_str(dt(edate)+' 07:00:00')}, {sql_str(dt(edate)+' 07:00:00')});")
            # some expenses
            for k in range(2 if role=='ado' else 1):
                eday = min(10 + k*8 + random.randint(0,5), 28)
                edate2 = date(d.year,d.month,eday)
                if START <= edate2 <= END and random.random() < 0.7:
                    amt2 = round(random.uniform(1000, 15000),2)
                    tid = tx_id; tx_id += 1
                    desc = random.choice(['Snack','Transport','Cahier','Stylo','Jeu','Écouteurs','Bonbons'])
                    w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'sortie', {amt2}, 'ponctuelle', {sql_str(desc)}, {sql_str(dt(edate2))}, NULL, {CAT_LOISIRS}, {mid}, {uid}, NULL, {sql_str(dt(edate2)+' 16:00:00')}, {sql_str(dt(edate2)+' 16:00:00')});")
            # next month
            if d.month == 12:
                d = date(d.year+1,1,1)
            else:
                d = date(d.year,d.month+1,1)

        # demandes
        for i in range(18):
            did = demande_id; demande_id += 1
            req_day = START + timedelta(days=random.randint(0, max(1,(END-START).days-1)))
            statut = random.choice(['en_attente','accepte','refuse','accepte','accepte'])
            montant = round(random.uniform(2000, 50000),2)
            motif = random.choice(MOTIFS)
            commentaire = None
            traite_par = None
            date_traitement = None
            linked_tx = None
            if statut != 'en_attente':
                traite_par = parent_user_id
                dtr = datetime(req_day.year, req_day.month, req_day.day, 10, 0, 0) + timedelta(days=random.randint(0,3))
                date_traitement = dtt(dtr)
                commentaire = 'D accord' if statut=='accepte' else 'Pas cette fois'
            w(f"INSERT INTO demandes_argent (id, foyer_id, membre_id, montant, motif, statut, commentaire, traite_par, date_traitement, created_at, updated_at) VALUES ({did}, {fid}, {mid}, {montant}, {sql_str(motif)}, {sql_str(statut)}, {sql_str(commentaire)}, {sql_str(traite_par) if traite_par is None else traite_par}, {sql_str(date_traitement)}, {sql_str(dtt(datetime(req_day.year,req_day.month,req_day.day,9,0,0)))}, {sql_str(date_traitement or dtt(datetime(req_day.year,req_day.month,req_day.day,9,0,0)))});")
            if statut == 'accepte':
                tid = tx_id; tx_id += 1
                # accepted demand creates entree for member
                w(f"INSERT INTO transactions (id, foyer_id, type, montant, frequence, description, date_transaction, enveloppe_id, categorie_id, membre_id, auteur_id, demande_id, created_at, updated_at) VALUES ({tid}, {fid}, 'entree', {montant}, 'ponctuelle', {sql_str('Demande acceptée: '+motif)}, {sql_str(req_day.strftime('%Y-%m-%d'))}, NULL, {CAT_ARGENT_POCHE}, {mid}, {parent_user_id}, {did}, {sql_str(date_traitement)}, {sql_str(date_traitement)});")

    # gouts for all family members
    for (mid, uid, role, name) in family_membres:
        sample = random.sample(GOUTS_ITEMS, k=random.randint(6,10))
        for aliment, avis in sample:
            gid = gout_id; gout_id += 1
            w(f"INSERT INTO gouts (id, membre_id, aliment, avis, created_at, updated_at) VALUES ({gid}, {mid}, {sql_str(aliment)}, {sql_str(avis)}, '2024-12-15 08:00:00', '2024-12-15 08:00:00');")

    # courses weekly for 2 years (every week) ~104 weeks * 6 items = 624 per family
    d = date(2024, 12, 2)  # a Monday
    # adjust to Monday
    d = d - timedelta(days=d.weekday())
    while d <= END:
        nitems = random.randint(5,9)
        items = random.sample(COURSE_ITEMS, k=nitems)
        for item in items:
            cid2 = course_id; course_id += 1
            qty = random.choice([1,1,1,2,3,5])
            price = round(random.uniform(500, 25000),2)
            achete = 1 if d < TODAY - timedelta(days=7) else random.choice([0,1])
            w(f"INSERT INTO liste_courses (id, foyer_id, semaine_debut, article, quantite, prix_estime, achete, ajoute_par, created_at, updated_at) VALUES ({cid2}, {fid}, {sql_str(dt(d))}, {sql_str(item)}, {qty}, {price}, {achete}, {parent_user_id}, {sql_str(dt(d)+' 07:00:00')}, {sql_str(dt(d)+' 07:00:00')});")
        d = d + timedelta(days=7)

w("COMMIT;")
w("PRAGMA foreign_keys=ON;")

with open('database/data.sql','w',encoding='utf-8') as f:
    f.write('\n'.join(out) + '\n')

print('users', user_id-100, 'foyers', foyer_id-100, 'membres', membre_id-100)
print('categories', cat_id-100, 'enveloppes', env_id-100)
print('transactions', tx_id-1000, 'demandes', demande_id-100)
print('gouts', gout_id-100, 'courses', course_id-100)
print('lines', len(out))
