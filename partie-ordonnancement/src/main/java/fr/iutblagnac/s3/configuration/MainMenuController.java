package fr.iutblagnac.s3.configuration;

import javafx.fxml.FXML;
import javafx.scene.chart.BarChart;
import javafx.scene.chart.CategoryAxis;
import javafx.scene.chart.XYChart;
import javafx.scene.control.Button;
import javafx.scene.control.TableColumn;
import javafx.scene.control.TableView;
import javafx.scene.control.cell.PropertyValueFactory;
import de.siegmar.fastcsv.reader.CsvReader;
import de.siegmar.fastcsv.reader.NamedCsvRecord;

import java.nio.file.Files;
import java.nio.file.Path;
import java.util.Optional;

public class MainMenuController {

    @FXML
    private Button btnLancer;

    @FXML
    private TableView<SimulationModel> tableMetriques;
    @FXML
    private TableColumn<SimulationModel, String> colAlgo;
    @FXML
    private TableColumn<SimulationModel, Number> colMakespan;
    @FXML
    private TableColumn<SimulationModel, Number> colAttente;
    @FXML
    private TableColumn<SimulationModel, Number> colReponse;
    @FXML
    private TableColumn<SimulationModel, Number> colEnergie;

    @FXML
    private BarChart<String, Number> chartComparaison;
    @FXML
    private BarChart<String, Number> chartEnergie;

    private Runnable apresSimulation = () -> {}; // donné par App pour recharger les Gantt

    public void setApresSimulation(Runnable action) {
        apresSimulation = action;
    }

    @FXML
    public void initialize() {
        colAlgo.setCellValueFactory(new PropertyValueFactory<>("algo"));
        colMakespan.setCellValueFactory(new PropertyValueFactory<>("makespan"));
        colAttente.setCellValueFactory(new PropertyValueFactory<>("tempsAttenteMoyen"));
        colReponse.setCellValueFactory(new PropertyValueFactory<>("tempsReponseMoyen"));
        colEnergie.setCellValueFactory(new PropertyValueFactory<>("energieConsommee"));

        btnLancer.setOnAction(event -> lancerSimulation());

        CategoryAxis xAxisBar = (CategoryAxis) chartComparaison.getXAxis();
        if (xAxisBar != null) xAxisBar.setTickLabelRotation(45);

        CategoryAxis xAxisEnergie = (CategoryAxis) chartEnergie.getXAxis();
        if (xAxisEnergie != null) xAxisEnergie.setTickLabelRotation(45);
    }

    @FXML
    public void lancerSimulation() {
        try {
            // Sous Windows la commande s'appelle "python", sur Mac et Linux "python3"
            String python = System.getProperty("os.name").startsWith("Windows") ? "python" : "python3";
            ProcessBuilder pb = new ProcessBuilder(python, "src-python/main.py", App.CONFIG_TEST.toString());
            pb.directory(App.RACINE.toFile());
            pb.redirectErrorStream(true);
            Process process = pb.start();

            try (java.io.BufferedReader reader = new java.io.BufferedReader(new java.io.InputStreamReader(process.getInputStream()))) {
                String ligne;
                while ((ligne = reader.readLine()) != null) {
                    System.out.println("[PYTHON] " + ligne);
                }
            }

            int exitCode = process.waitFor();
            if (exitCode != 0) {
                System.err.println("Le script Python a échoué avec le code : " + exitCode);
                return;
            }

            tableMetriques.getItems().clear();
            chartComparaison.getData().clear();
            chartEnergie.getData().clear();

            chargerMetriquesCsv(App.RACINE.resolve("src-python/Outputs/Test1/FIFO_metriques.csv"), "FIFO");
            chargerMetriquesCsv(App.RACINE.resolve("src-python/Outputs/Test1/RR_metriques.csv"), "Round Robin");

            mettreAJourGraphiques();
            apresSimulation.run(); // recharge les onglets Gantt

        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    private void chargerMetriquesCsv(Path path, String nomAlgo) {
        if (!Files.exists(path)) {
            return;
        }

        try (CsvReader<NamedCsvRecord> reader = CsvReader.builder().ofNamedCsvRecord(path)) {
            for (NamedCsvRecord ligne : reader) {
                double attente = lireDouble(ligne, "temps_attente_moyen");
                double reponse = lireDouble(ligne, "temps_reponse_moyen");
                double makespan = lireDouble(ligne, "makespan");
                double energie = lireDouble(ligne, "energie_consommee", "energie_consommee_totale");

                tableMetriques.getItems().add(new SimulationModel(nomAlgo, makespan, attente, reponse, energie));
            }
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    private double lireDouble(NamedCsvRecord ligne, String... nomsPossibles) {
        for (String nom : nomsPossibles) {
            Optional<String> val = ligne.findField(nom);
            if (val.isPresent() && !val.get().isBlank()) {
                return Double.parseDouble(val.get().trim());
            }
        }
        return 0.0;
    }

    private void mettreAJourGraphiques() {
        XYChart.Series<String, Number> serieMakespan = new XYChart.Series<>();
        serieMakespan.setName("Makespan");

        XYChart.Series<String, Number> serieEnergie = new XYChart.Series<>();
        serieEnergie.setName("Énergie");

        for (SimulationModel sim : tableMetriques.getItems()) {
            serieMakespan.getData().add(new XYChart.Data<>(sim.getAlgo(), sim.getMakespan()));
            serieEnergie.getData().add(new XYChart.Data<>(sim.getAlgo(), sim.getEnergieConsommee()));
        }

        chartComparaison.getData().add(serieMakespan);
        chartEnergie.getData().add(serieEnergie);
    }
}