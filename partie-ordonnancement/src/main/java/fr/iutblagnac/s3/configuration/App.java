package fr.iutblagnac.s3.configuration;

import java.nio.file.Files;
import java.nio.file.Path;

import javafx.application.Application;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Tab;
import javafx.scene.control.TabPane;
import javafx.stage.Stage;

public class App extends Application {

    // Dossier partie-ordonnancement, que l'appli soit lancée depuis lui ou depuis la racine du dépôt
    static final Path RACINE = trouverRacine();

    private static Path trouverRacine() {
        Path courant = Path.of("").toAbsolutePath();
        Path sousDossier = courant.resolve("partie-ordonnancement");
        if (Files.isDirectory(sousDossier)) {
            return sousDossier;
        }
        return courant;
    }

    static final Path CONFIG_TEST = RACINE.resolve("src-python/Inputs/Test1/config.txt"); // config chargée au démarrage

    @Override
    public void start(Stage stage) throws Exception {
        Parent vueMain = new FXMLLoader(App.class.getResource("mainMenu.fxml")).load();
        Parent vueProcessus = new FXMLLoader(App.class.getResource("gantt-view.fxml")).load();
        Parent vueProcesseur = new FXMLLoader(App.class.getResource("gantt-processeur-view.fxml")).load();

        Tab ongletMain = new Tab("Onglet principal", vueMain);
        ongletMain.setClosable(false);
        Tab ongletProcessus = new Tab("Vue par processus", vueProcessus);
        ongletProcessus.setClosable(false);
        Tab ongletProcesseur = new Tab("Vue par processeur", vueProcesseur);
        ongletProcesseur.setClosable(false);

        ConfigurationPane formulaire = new ConfigurationPane(RACINE);
        formulaire.ouvrir(CONFIG_TEST); // affiche une erreur dans le formulaire si le fichier manque
        Tab ongletConfig = new Tab("Configuration", formulaire);
        ongletConfig.setClosable(false);

        TabPane onglets = new TabPane(ongletMain, ongletConfig, ongletProcessus, ongletProcesseur);
        Scene scene = new Scene(onglets, 1050, 620);
        stage.setTitle("Comparaison d'ordonnanceurs");
        stage.setScene(scene);
        stage.show();
    }

    public static void main(String[] args) {
        launch(args);
    }
}