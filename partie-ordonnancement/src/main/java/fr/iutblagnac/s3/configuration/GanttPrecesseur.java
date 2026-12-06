package fr.iutblagnac.s3.configuration;

import com.flexganttfx.model.Layer;
import com.flexganttfx.model.Row;
import com.flexganttfx.model.activity.MutableActivityBase;
import com.flexganttfx.model.layout.GanttLayout;
import com.flexganttfx.model.timeline.SimpleUnitTimelineModel;
import com.flexganttfx.view.GanttChart;
import com.flexganttfx.view.container.MultiGanttChartContainer;
import com.flexganttfx.view.graphics.GraphicsBase;
import javafx.application.Platform;
import javafx.fxml.FXML;
import javafx.scene.control.CheckBox;
import javafx.scene.control.Label;
import javafx.scene.control.TreeTableView;
import javafx.scene.layout.HBox;
import javafx.scene.layout.StackPane;

import java.io.IOException;
import java.nio.file.Path;
import java.time.Instant;
import java.time.format.DateTimeFormatter;
import java.time.format.DateTimeFormatterBuilder;
import java.time.temporal.ChronoField;
import java.util.ArrayList;
import java.util.HashSet;
import java.util.LinkedHashMap;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;

/**
 * Contrôleur JavaFX affichant les résultats d'ordonnancement sous forme de
 * diagrammes de Gantt organisés par processeur.
 *
 * <p>Chaque ligne représente un processeur. Les tranches d'exécution sont
 * regroupées par algorithme puis affichées sur les lignes correspondantes.
 * Le contrôleur permet aussi de masquer dynamiquement certains processeurs.</p>
 */
public class GanttPrecesseur {

    /** Conteneur JavaFX contenant les cases à cocher de filtrage. */
    @FXML private HBox barreFiltre;

    /** Conteneur JavaFX dans lequel les diagrammes de Gantt sont ajoutés. */
    @FXML private StackPane ganttContainer;

    /**
     * Ligne du tableau associée à un processeur dans un diagramme de Gantt.
     */
    static class Ligne extends Row<Ligne, Ligne, MutableActivityBase<String>> {
        /**
         * Crée une ligne portant le nom du processeur.
         *
         * @param nom nom du processeur
         */
        public Ligne(String nom) {
            super(nom);
        }
    }

    /**
     * Initialise la vue JavaFX et charge la configuration d'exemple si elle est
     * disponible dans le dossier du projet.
     */
    @FXML
    public void initialize() {
        chargerDepuisConfig(App.CONFIG_TEST);
    }

    /**
     * Charge les résultats d'ordonnancement décrits dans un fichier de configuration.
     *
     * @param fichierConfig chemin du fichier {@code config.txt} à lire
     */
    public void chargerDepuisConfig(Path fichierConfig) {
        try {
            List<ResultatOrdonnancement> resultats = LecteurCsv.chargerDepuisConfig(fichierConfig, App.RACINE);
            afficherResultats(resultats);
            if (resultats.isEmpty()) {
                ganttContainer.getChildren().setAll(new Label("Aucun résultat : lancer d'abord le script Python"));
            }
        } catch (IOException | IllegalArgumentException e) { // IllegalArgument : clé ou nombre invalide
            ganttContainer.getChildren().setAll(new Label("Lecture impossible : " + e.getMessage()));
        }
    }

    /**
     * Construit et affiche un diagramme de Gantt pour chaque résultat fourni.
     *
     * @param resultats résultats des algorithmes à représenter par processeur
     */
    public void afficherResultats(List<ResultatOrdonnancement> resultats) {
        ganttContainer.getChildren().clear();
        barreFiltre.getChildren().removeIf(node -> node instanceof CheckBox);

        if (resultats == null || resultats.isEmpty()) {
            return;
        }

        DateTimeFormatter tickFormatter = new DateTimeFormatterBuilder()
                .appendLiteral("Tick ")
                .appendValue(ChronoField.MILLI_OF_SECOND)
                .toFormatter();

        MultiGanttChartContainer conteneur = new MultiGanttChartContainer();
        Map<GanttChart<Ligne>, Map<String, Ligne>> registresParChart = new LinkedHashMap<>();
        Set<String> nomsProcesseurs = new LinkedHashSet<>();
        long finMax = 0;

        for (ResultatOrdonnancement res : resultats) {
            Map<String, Ligne> registre = new LinkedHashMap<>();
            GanttChart<Ligne> chart = construireGantt(res, registre);

            chart.getTimeline().setModel(new SimpleUnitTimelineModel());
            chart.getTimeline().getDateline().setModel(new TickDatelineModel());
            chart.getTimeline().getEventline().setDateTimeFormatter(tickFormatter);

            conteneur.getGanttCharts().add(chart);
            registresParChart.put(chart, registre);

            for (InfoProcessus p : res.getProcessus()) {
                finMax = Math.max(finMax, p.getFin());
                for (Tranche t : p.getTranches()) {
                    if (t.getType() == Tranche.Type.EXECUTION) {
                        nomsProcesseurs.add(t.getName());
                    }
                }
            }
        }

        ganttContainer.getChildren().add(conteneur);

        // Les cases à cocher permettent d'afficher ou de masquer chaque processeur.
        Set<String> visibles = new HashSet<>(nomsProcesseurs);
        for (String processeur : nomsProcesseurs) {
            CheckBox cb = new CheckBox(processeur);
            cb.setSelected(true);
            cb.selectedProperty().addListener((obs, oldVal, coche) -> {
                if (coche) {
                    visibles.add(processeur);
                } else {
                    visibles.remove(processeur);
                }
                registresParChart.forEach((chart, registre) ->
                        filtrerLignes(chart, registre, visibles));
            });
            barreFiltre.getChildren().add(cb);
        }

        long borneFin = Math.max(1, finMax + 1);
        GanttChart<?> premierGantt = conteneur.getGanttCharts().get(0);
        Platform.runLater(() -> premierGantt.getTimeline()
                .showRange(Instant.EPOCH, Instant.EPOCH.plusMillis(borneFin)));
    }

    /**
     * Construit le diagramme d'un algorithme en regroupant ses tranches
     * d'exécution sur les lignes des processeurs concernés.
     *
     * @param res résultat de l'algorithme à représenter
     * @param registreLignes association entre les noms de processeurs et leurs lignes
     * @return diagramme construit pour cet algorithme
     */
    private GanttChart<Ligne> construireGantt(ResultatOrdonnancement res,
                                               Map<String, Ligne> registreLignes) {
        GanttChart<Ligne> chart = initialiserGantt(res.getNomAlgo());
        Layer layerExecution = chart.getLayers().get(0);

        for (InfoProcessus p : res.getProcessus()) {
            for (Tranche originale : p.getTranches()) {
                if (originale.getType() != Tranche.Type.EXECUTION) {
                    continue;
                }

                String nomProcesseur = originale.getName();
                Ligne ligne = registreLignes.computeIfAbsent(nomProcesseur,
                        k -> {
                            Ligne nouvelle = new Ligne(k);
                            chart.getRoot().getChildren().add(nouvelle);
                            return nouvelle;
                        });

                Tranche trancheProcessus = new Tranche(
                        Tranche.Type.EXECUTION,
                        res.getNomAlgo(),
                        p.getPid(),
                        p.getPid(),
                        originale.getDebutTick(),
                        originale.getFinTick()
                );
                ligne.addActivity(layerExecution, trancheProcessus);
            }
        }

        return chart;
    }

    /**
     * Initialise un diagramme avec son titre, sa couche d'exécution et son tableau.
     *
     * @param nomAlgo nom affiché dans l'en-tête du diagramme
     * @return diagramme initialisé, prêt à recevoir les lignes et les activités
     */
    private GanttChart<Ligne> initialiserGantt(String nomAlgo) {
        Ligne racine = new Ligne(nomAlgo);
        racine.setExpanded(true);

        GanttChart<Ligne> chart = new GanttChart<>(racine);
        chart.getLayers().add(new Layer("Exécution"));

        TreeTableView<Ligne> table = chart.getTreeTable();
        table.setShowRoot(false);
        table.setFixedCellSize(38);
        table.setMinWidth(180);
        table.setPrefWidth(180);

        if (!table.getColumns().isEmpty()) {
            table.getColumns().get(0).setText(nomAlgo);
            table.getColumns().get(0).setPrefWidth(180);
        }

        GraphicsBase<Ligne> graphics = chart.getGraphics();
        ProcessusBarRenderer renderer = new ProcessusBarRenderer(graphics);
        graphics.setActivityRenderer(Tranche.class, GanttLayout.class, renderer);

        return chart;
    }

    /**
     * Met à jour les lignes affichées dans un diagramme selon le filtre actif.
     *
     * @param chart diagramme dont les lignes doivent être filtrées
     * @param toutesLesLignes ensemble des lignes disponibles dans le diagramme
     * @param visibles noms des processeurs actuellement sélectionnés
     */
    private void filtrerLignes(GanttChart<Ligne> chart,
                               Map<String, Ligne> toutesLesLignes,
                               Set<String> visibles) {
        List<Ligne> aAfficher = new ArrayList<>();
        for (Map.Entry<String, Ligne> entree : toutesLesLignes.entrySet()) {
            if (visibles.contains(entree.getKey())) {
                aAfficher.add(entree.getValue());
            }
        }
        chart.getRoot().getChildren().setAll(aAfficher);
    }
}
