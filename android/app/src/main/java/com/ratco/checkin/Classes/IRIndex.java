package com.ratco.checkin.Classes;

import java.util.List;

public class IRIndex {

    Long index;

    public List<IndexKey> keys;

    public IRIndex(Long index) {
        this.index = index;
    }

    public Long getIndex() {
        return index;
    }

    public void setIndex(Long index) {
        this.index = index;
    }

}
