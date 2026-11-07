package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.IndexKey;

import java.util.List;

public interface GetIndexKeysCallback {
    void onSuccess(List<IndexKey> keys);
    void onError(String error);

}
