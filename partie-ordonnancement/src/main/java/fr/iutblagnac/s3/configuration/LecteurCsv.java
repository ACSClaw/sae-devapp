package fr.iutblagnac.s3.configuration;

import de.siegmar.fastcsv.reader.CsvReader;
import de.siegmar.fastcsv.reader.NamedCsvRecord;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.*;

public class LecteurCsv {

    /**
     * Lit config.txt et charge les CSV de chaque politique listée dans politiques_a_exec.
     * Les chemins du fichier sont relatifs à racine (dossier partie-ordonnancement).
     */
    public static List<ResultatOrdonnancement> chargerDepuisConfig(Path fichierConfig, Path racine) throws IOException {
        Map<String, String> config = lireConfig(fichierConfig);

        Path baseGlobal = racine.resolve(exigerCle(config, "fichier_sortie_global"));
        Path baseDetaille = racine.resolve(exigerCle(config, "fichier_sortie_detaille"));
        String politiquesStr = exigerCle(config, "politiques_a_exec");
        String quantum = config.getOrDefault("quantum", "").trim();

        List<ResultatOrdonnancement> resultats = new ArrayList<>();

        for (String brut : politiquesStr.split(",")) {
            String politique = brut.trim();
            if (politique.isEmpty()) {
                continue;
            }

            Path fichierGlobal = FichierPolitique(baseGlobal, politique);
            Path fichierDetaille = FichierPolitique(baseDetaille, politique);

            if (Files.exists(fichierGlobal) && Files.exists(fichierDetaille)) {
                String nomAffiche = (politique.equalsIgnoreCase("RR") && !quantum.isEmpty()) ? politique + " (q=" + quantum + ")" : politique;

                resultats.add(chargerAlgorithme(nomAffiche, fichierGlobal, fichierDetaille));
            } else {
                System.err.println("Fichiers introuvables pour " + politique
                        + " : " + fichierGlobal + " / " + fichierDetaille);
            }
        }

        return resultats;
    }

    /**
     * Charge un algorithme à partir de ses deux CSV (global + détaillé)
     * et déduit automatiquement les périodes d'attente.
     */
    public static ResultatOrdonnancement chargerAlgorithme(String nomAlgo, Path fichierGlobal, Path fichierDetaille) throws IOException {

        // 1. Création directe des tranches d'exécution, regroupées par processus
        Map<String, List<Tranche>> execParPid = new HashMap<>();
        try (CsvReader<NamedCsvRecord> reader = CsvReader.builder().ofNamedCsvRecord(fichierDetaille)) {
            for (NamedCsvRecord ligne : reader) {
                String pid = lireChamp(ligne, "id");
                long debut = Long.parseLong(lireChamp(ligne, "date_debut_execution", "date_debut"));
                long fin = Long.parseLong(lireChamp(ligne, "date_fin_execution", "date_fin"));
                String cpu = lireChamp(ligne, "id_processeur", "processeur").replace('_', ' ');

                Tranche trancheExec = new Tranche(Tranche.Type.EXECUTION, nomAlgo, pid, cpu, debut, fin);
                execParPid.computeIfAbsent(pid, k -> new ArrayList<>()).add(trancheExec);
            }
        }

        // 2. Lecture du fichier global + insertion des tranches d'attente entre les exécutions
        List<InfoProcessus> processus = new ArrayList<>();
        try (CsvReader<NamedCsvRecord> reader = CsvReader.builder().ofNamedCsvRecord(fichierGlobal)) {
            for (NamedCsvRecord ligne : reader) {
                String pid = lireChamp(ligne, "id");
                long soumission = Long.parseLong(lireChamp(ligne, "date_soumission"));
                long debut = Long.parseLong(lireChamp(ligne, "date_debut_execution", "date_debut"));
                long fin = Long.parseLong(lireChamp(ligne, "date_fin_execution", "date_fin"));

                List<Tranche> execs = new ArrayList<>(execParPid.getOrDefault(pid, List.of()));
                execs.sort(Comparator.comparingLong(Tranche::getDebutTick));

                List<Tranche> tranches = new ArrayList<>();
                long curseur = soumission;

                for (Tranche exec : execs) {
                    if (exec.getDebutTick() > curseur) {
                        tranches.add(new Tranche(
                                Tranche.Type.ATTENTE, nomAlgo, pid, "Attente", curseur, exec.getDebutTick()
                        ));
                    }
                    tranches.add(exec);
                    curseur = Math.max(curseur, exec.getFinTick());
                }

                processus.add(new InfoProcessus(pid, soumission, debut, fin, tranches));
            }
        }

        return new ResultatOrdonnancement(nomAlgo, processus);
    }

    private static Map<String, String> lireConfig(Path fichierConfig) throws IOException {
        Map<String, String> map = new HashMap<>();
        for (String ligne : Files.readAllLines(fichierConfig)) {
            String propre = ligne.trim();
            if (propre.isEmpty() || propre.startsWith("#")) {
                continue;
            }
            int index = propre.indexOf('=');
            if (index > 0) {
                map.put(propre.substring(0, index).trim(), propre.substring(index + 1).trim());
            }
        }
        return map;
    }

    private static String exigerCle(Map<String, String> config, String cle) {
        String valeur = config.get(cle);
        if (valeur == null || valeur.isBlank()) {
            throw new IllegalArgumentException("Clé manquante dans config.txt : " + cle);
        }
        return valeur;
    }

    private static Path FichierPolitique(Path cheminBase, String politique) {
        Path dossier = cheminBase.getParent();
        String nomFichier = politique + "_" + cheminBase.getFileName().toString();
        Path candidat = (dossier != null) ? dossier.resolve(nomFichier) : Path.of(nomFichier);

        if (!Files.exists(candidat) && nomFichier.contains("allocation")) {
            String alternatif = nomFichier.replace("allocation", "alocation");
            Path candidatAlt = (dossier != null) ? dossier.resolve(alternatif) : Path.of(alternatif);
            if (Files.exists(candidatAlt)) {
                return candidatAlt;
            }
        }
        return candidat;
    }

    private static String lireChamp(NamedCsvRecord ligne, String... nomsPossibles) {
        for (String nom : nomsPossibles) {
            Optional<String> valeur = ligne.findField(nom);
            if (valeur.isPresent()) {
                return valeur.get().trim();
            }
        }
        throw new IllegalArgumentException(
                "Aucune des colonnes " + Arrays.toString(nomsPossibles) + " trouvée dans le CSV."
        );
    }
}