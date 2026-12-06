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
import javafx.beans.property.ReadOnlyStringWrapper;
import javafx.fxml.FXML;
import javafx.scene.control.CheckBox;
import javafx.scene.control.Label;
import javafx.scene.control.TreeTableColumn;
import javafx.scene.control.TreeTableView;
import javafx.scene.layout.HBox;
import javafx.scene.layout.StackPane;

import java.io.IOException;
import java.nio.file.Path;
import java.time.Instant;
import java.time.format.DateTimeFormatter;
import java.time.format.DateTimeFormatterBuilder;
import java.time.temporal.ChronoField;
import java.util.*;

public class GanttController {

    @FXML private HBox barreFiltre;
    @FXML private StackPane ganttContainer;

    static class Ligne extends Row<Ligne, Ligne, MutableActivityBase<String>> {
        public Ligne(String nom) {
            super(nom);
        }
    }

    @FXML
    public void initialize() {
        chargerDepuisConfig(App.CONFIG_TEST);
    }

    /**
     * Point d'entrée à appeler depuis l'onglet de paramétrage après exécution du script Python.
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

    public void afficherResultats(List<ResultatOrdonnancement> resultats) {
        ganttContainer.getChildren().clear();
        barreFiltre.getChildren().removeIf(node -> node instanceof CheckBox);

        if (resultats == null || resultats.isEmpty()) {
            return;
        }

        DateTimeFormatter tickFormatter = new DateTimeFormatterBuilder().appendLiteral("Tick ").appendValue(ChronoField.MILLI_OF_SECOND).toFormatter();

        MultiGanttChartContainer conteneur = new MultiGanttChartContainer();
        Map<GanttChart<Ligne>, Map<String, Ligne>> registresParChart = new LinkedHashMap<>();
        Set<String> nomsProcessus = new LinkedHashSet<>();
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
                nomsProcessus.add(p.getPid());
                finMax = Math.max(finMax, p.getFin());
            }
        }

        ganttContainer.getChildren().add(conteneur);

        // Cases à cocher générées dynamiquement selon les processus présents
        Set<String> visibles = new HashSet<>(nomsProcessus);
        for (String pid : nomsProcessus) {
            CheckBox cb = new CheckBox(pid);
            cb.setSelected(true);
            cb.selectedProperty().addListener((obs, oldVal, coche) -> {
                if (coche) visibles.add(pid);
                else visibles.remove(pid);

                registresParChart.forEach((chart, registre) -> filtrerLignes(chart, registre, visibles));
            });
            barreFiltre.getChildren().add(cb);
        }

        // Cadrage automatique sur [0, finMax + 1]
        long borneFin = Math.max(1, finMax + 1);
        GanttChart<?> premierGantt = conteneur.getGanttCharts().get(0);
        Platform.runLater(() ->
                premierGantt.getTimeline().showRange(Instant.EPOCH, Instant.EPOCH.plusMillis(borneFin))
        );
    }

    private GanttChart<Ligne> construireGantt(ResultatOrdonnancement res, Map<String, Ligne> registreLignes) {
        Map<String, String[]> infosTableau = new HashMap<>();
        for (InfoProcessus p : res.getProcessus()) {
            infosTableau.put(p.getPid(), new String[]{
                    Long.toString(p.getSoumission()),
                    Long.toString(p.getDebut()),
                    Long.toString(p.getFin())
            });
        }

        GanttChart<Ligne> chart = initialiserGantt(res.getNomAlgo(), infosTableau);
        Layer layerAttente = chart.getLayers().get(0);
        Layer layerExec = chart.getLayers().get(1);
        Layer layerSoum = chart.getLayers().get(2);

        for (InfoProcessus p : res.getProcessus()) {
            Ligne ligne = new Ligne(p.getPid());

            ligne.addActivity(layerSoum, new Tranche(
                    Tranche.Type.SOUMISSION, res.getNomAlgo(), p.getPid(), "Soumis", p.getSoumission(), p.getSoumission()
            ));

            for (Tranche t : p.getTranches()) {
                Layer cible = switch (t.getType()) {
                    case EXECUTION -> layerExec;
                    case ATTENTE -> layerAttente;
                    case SOUMISSION -> layerSoum;
                };
                ligne.addActivity(cible, t);
            }

            chart.getRoot().getChildren().add(ligne);
            registreLignes.put(p.getPid(), ligne);
        }

        return chart;
    }

    private GanttChart<Ligne> initialiserGantt(String nomAlgo, Map<String, String[]> infosTableau) {
        Ligne racine = new Ligne(nomAlgo);
        racine.setExpanded(true);

        GanttChart<Ligne> chart = new GanttChart<>(racine);
        chart.getLayers().addAll(
                new Layer("Attente"),
                new Layer("Exécution"),
                new Layer("Soumission")
        );

        TreeTableView<Ligne> table = chart.getTreeTable();
        table.setShowRoot(false);
        table.setFixedCellSize(38);
        table.setMinWidth(290);
        table.setPrefWidth(290);

        if (!table.getColumns().isEmpty()) {
            table.getColumns().get(0).setText(nomAlgo);
            table.getColumns().get(0).setPrefWidth(105);
        }
        ajouterColonne(table, "Soum.", infosTableau, 0);
        ajouterColonne(table, "Déb.", infosTableau, 1);
        ajouterColonne(table, "Fin", infosTableau, 2);

        GraphicsBase<Ligne> graphics = chart.getGraphics();
        ProcessusBarRenderer renderer = new ProcessusBarRenderer(graphics);
        graphics.setActivityRenderer(Tranche.class, GanttLayout.class, renderer);

        return chart;
    }

    private void filtrerLignes(GanttChart<Ligne> chart, Map<String, Ligne> toutesLesLignes, Set<String> visibles) {
        List<Ligne> aAfficher = new ArrayList<>();
        for (Map.Entry<String, Ligne> e : toutesLesLignes.entrySet()) {
            if (visibles.contains(e.getKey())) {
                aAfficher.add(e.getValue());
            }
        }
        chart.getRoot().getChildren().setAll(aAfficher);
    }

    private void ajouterColonne(TreeTableView<Ligne> table, String titre, Map<String, String[]> infos, int index) {
        TreeTableColumn<Ligne, String> col = new TreeTableColumn<>(titre);
        col.setPrefWidth(50);
        col.setStyle("-fx-alignment: CENTER;");
        col.setCellValueFactory(param -> {
            Ligne ligne = param.getValue().getValue();
            String[] valeurs = (ligne != null) ? infos.get(ligne.getName()) : null;
            return new ReadOnlyStringWrapper(valeurs != null ? valeurs[index] : "");
        });
        table.getColumns().add(col);
    }
}