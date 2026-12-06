package fr.iutblagnac.s3.configuration;

import javafx.beans.property.DoubleProperty;
import javafx.beans.property.SimpleDoubleProperty;
import javafx.beans.property.SimpleStringProperty;
import javafx.beans.property.StringProperty;

public class SimulationModel {

    private final StringProperty algo;
    private final DoubleProperty makespan;
    private final DoubleProperty tempsAttenteMoyen;
    private final DoubleProperty tempsReponseMoyen;
    private final DoubleProperty energieConsommee;

    public SimulationModel(String algo, double makespan, double tempsAttenteMoyen, double tempsReponseMoyen, double energieConsommee) {
        this.algo = new SimpleStringProperty(algo);
        this.makespan = new SimpleDoubleProperty(makespan);
        this.tempsAttenteMoyen = new SimpleDoubleProperty(tempsAttenteMoyen);
        this.tempsReponseMoyen = new SimpleDoubleProperty(tempsReponseMoyen);
        this.energieConsommee = new SimpleDoubleProperty(energieConsommee);
    }

    public String getAlgo() { return algo.get(); }
    public StringProperty algoProperty() { return algo; }

    public double getMakespan() { return makespan.get(); }
    public DoubleProperty makespanProperty() { return makespan; }

    public double getTempsAttenteMoyen() { return tempsAttenteMoyen.get(); }
    public DoubleProperty tempsAttenteMoyenProperty() { return tempsAttenteMoyen; }

    public double getTempsReponseMoyen() { return tempsReponseMoyen.get(); }
    public DoubleProperty tempsReponseMoyenProperty() { return tempsReponseMoyen; }

    public double getEnergieConsommee() { return energieConsommee.get(); }
    public DoubleProperty energieConsommeeProperty() { return energieConsommee; }
}