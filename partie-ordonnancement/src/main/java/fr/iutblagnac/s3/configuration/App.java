package fr.iutblagnac.s3.configuration;

import javafx.application.Application;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Tab;
import javafx.scene.control.TabPane;
import javafx.stage.Stage;

public class App extends Application {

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

        TabPane onglets = new TabPane(ongletMain, ongletProcessus, ongletProcesseur);
        Scene scene = new Scene(onglets, 1050, 620);
        stage.setTitle("Comparaison d'ordonnanceurs");
        stage.setScene(scene);
        stage.show();
    }

    public static void main(String[] args) {
        launch(args);
    }
}