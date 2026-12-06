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
import javafx.scene.control.TreeTableView;
import javafx.scene.layout.HBox;
import javafx.scene.layout.StackPane;

import java.io.IOException;
import java.nio.file.Files;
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

public class GanttPrecesseur {

    @FXML private HBox barreFiltre;
    @FXML private StackPane ganttContainer;

    static class Ligne extends Row<Ligne, Ligne, MutableActivityBase<String>> {
        public Ligne(String nom) {
            super(nom);
        }
    }

    @FXML
    public void initialize() {
        Path fichierConfig = Path.of("src-python", "Inputs", "Test1", "config.txt");
        if (Files.exists(fichierConfig)) {
            chargerDepuisConfig(fichierConfig);
        }
    }

    public void chargerDepuisConfig(Path fichierConfig) {
        try {
            afficherResultats(LecteurCsv.chargerDepuisConfig(fichierConfig));
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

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
