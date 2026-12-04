package fr.iutblagnac.s3.configuration;

import java.util.List;

public class ResultatOrdonnancement {

    private final String nomAlgo;
    private final List<InfoProcessus> processus;

    public ResultatOrdonnancement(String nomAlgo, List<InfoProcessus> processus) {
        this.nomAlgo = nomAlgo;
        this.processus = processus;
    }

    public String getNomAlgo() {
        return nomAlgo;
    }

    public List<InfoProcessus> getProcessus() {
        return processus;
    }
}