package com.ratco.checkin.Classes;

import android.content.Context;
import android.util.Log;

import com.android.volley.Request;
import com.android.volley.toolbox.JsonObjectRequest;
import com.android.volley.toolbox.Volley;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.GetCategoryBrandIndexesCallback;
import com.ratco.checkin.Interfaces.GetIRCategoriesCallback;
import com.ratco.checkin.Interfaces.GetIndexKeysCallback;
import com.ratco.checkin.Interfaces.GetIrCategoryBrandsCallback;
import com.ratco.checkin.Interfaces.GetTuyaApiTokenCallback;
import com.ratco.checkin.Interfaces.SendOrderCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.thingclips.smart.android.common.utils.SHA256Util;
import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import java.io.UnsupportedEncodingException;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

public class IRManager {

    private static final String tokenUrl = "/v1.0/token?grant_type=1";
    public static DeviceBean irDevice;
    public static DeviceBean remoteDevice;
    public static IRCategory category;
    public static IRBrand brand;
    public static IRIndex index;
    public static String token;
    private final String powerCode = "power";
    private final String tempCode = "temp";
    private final String modeCode = "mode";
    private final String windCode = "mode";
    public static String COOLING_MODE = "0";
    public static String HEATING_MODE = "1";
    public static String AUTO_MODE = "2";
    public static String AIR_SUPPLY_MODE = "3";
    public static String DEHUMIDIFICATION_MODE = "4";
    public static String FAN_AUTO = "0";
    public static String FAN_LOW = "1";
    public static String FAN_MIDDLE = "2";
    public static String FAN_HIGH = "3";
    public static String POWER_ON = "1";
    public static String POWER_OFF = "0";
    String utf = "UTF-8";



    // get data functions
    // the server holds the token of the cloud: the steps that asked for it go on at once
    public void getTokenFromApi (Context co, GetTuyaApiTokenCallback order) {
        order.onSuccess("server");
    }

    public void getIRCategories(DeviceBean device, Context co, GetIRCategoriesCallback callback) {
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
                @Override
                public void onSuccess(String token) {
                    String url = "/v2.0/infrareds/" + device.devId + "/categories";
                    String unlockUrl = "https://openapi.tuyaeu.com"+url;

                    JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.GET, unlockUrl, null, response -> {
                        List<IRCategory> categories = new ArrayList<>();
                        try {
                            JSONArray arr = response.getJSONArray("result");
                            for (int i = 0; i < arr.length(); i++) {
                                JSONObject obj = arr.getJSONObject(i);
                                categories.add(new IRCategory(obj.getInt("category_id"), obj.getString("category_name")));
                            }
                            callback.onSuccess(categories);
                        } catch (JSONException e) {
                            callback.onError(e.getMessage());
                        }
                    }
                            , error -> callback.onError(error.toString())) {

                    };
                    Volley.newRequestQueue(co).add(tokenReq);
                }

                @Override
                public void onFailed(String error) {

                }
            });
    }
    public void getIRCategoryBrands(DeviceBean device,Context co, GetIrCategoryBrandsCallback callback) {
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
                @Override
                public void onSuccess(String token) {
                    String url = "/v2.0/infrareds/"+device.devId+"/categories/"+category.category_id+"/brands";
                    String unlockUrl = "https://openapi.tuyaeu.com"+url;
                    JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.GET, unlockUrl, null, response -> {
                        List<IRBrand> brands = new ArrayList<>();
                        try {
                            JSONArray arr = response.getJSONArray("result");
                            for (int i = 0; i < arr.length(); i++) {
                                JSONObject obj = arr.getJSONObject(i);
                                brands.add(new IRBrand(obj.getInt("brand_id"), obj.getString("brand_name")));
                            }
                            callback.onSuccess(brands);
                        } catch (JSONException e) {
                            callback.onError(e.getMessage());
                        }
                    }
                            , error -> callback.onError(error.toString())
                    ) {

                    };
                    Volley.newRequestQueue(co).add(tokenReq);
                }

                @Override
                public void onFailed(String error) {

                }
            });
    }
    public void getIRCategoryBrandControlIndexes(Context co, GetCategoryBrandIndexesCallback callback) {
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        if (irDevice == null) {
            new MessageDialog("No IR device selected", "error", co);
            return;
        }
        if (brand == null) {
            new MessageDialog("No brand selected", "error", co);
            return;
        }
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
                @Override
                public void onSuccess(String token) {
                    String url = "/v2.0/infrareds/"+irDevice.devId+"/categories/"+category.category_id+"/brands/"+brand.brand_id+"/remote-indexs";
                    String unlockUrl = "https://openapi.tuyaeu.com"+url;
                    JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.GET, unlockUrl, null, response -> {
                        List<IRIndex> indexes = new ArrayList<>();
                        try {
                            JSONObject res = response.getJSONObject("result");
                            JSONArray listObject = res.getJSONArray("remote_index_list");
                            for (int i = 0; i < listObject.length(); i++) {
                                JSONObject obj = listObject.getJSONObject(i);
                                indexes.add(new IRIndex(obj.getLong("remote_index")));
                            }
                            callback.onSuccess(indexes);
                        } catch (JSONException e) {
                            callback.onError(e.getMessage());
                        }
                    }
                            , error -> callback.onError(error.toString())
                    ) {

                    };
                    Volley.newRequestQueue(co).add(tokenReq);
                }

                @Override
                public void onFailed(String error) {

                }
            });
    }
    public void getCurrentStatus(DeviceBean device, String token, Context co) {
        String t = String.valueOf(Calendar.getInstance().getTimeInMillis());
        String url = "/v2.0/infrareds/"+device.devId+"/ac/status?remote_index="+1;
        String unlockUrl = "https://openapi.tuyaeu.com"+url;
        JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.GET, unlockUrl, null, response -> Log.d("IRRequest",response.toString())
                , error -> Log.d("IRRequest",error.toString())) {

        };
        Volley.newRequestQueue(co).add(tokenReq);
    }
    public void getIndexKeys(DeviceBean device, IRCategory category, IRBrand brand,Long index, String token, Context co, GetIndexKeysCallback callback) {
        String t = String.valueOf(Calendar.getInstance().getTimeInMillis());
        String url = "/v2.0/infrareds/"+device.devId+"/categories/"+category.category_id+"/brands/"+brand.brand_id+"/remotes/"+index+"/rules";
        String unlockUrl = "https://openapi.tuyaeu.com"+url;
        JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.GET, unlockUrl, null, response -> {
            List<IndexKey> keys = new ArrayList<>();
            try {
                JSONArray arr = response.getJSONArray("result");
                for (int i = 0; i < arr.length(); i++) {
                    JSONObject obj = arr.getJSONObject(i);
                    keys.add(new IndexKey(obj.getString("code"), obj.getString("key"), obj.getInt("key_id")));
                }
                callback.onSuccess(keys);
            } catch (JSONException e) {
                callback.onError(e.getMessage());
            }
        }
        , error -> {
            Log.d("IRRequest",error.toString());
            callback.onError(error.toString());
        }) {

};
        Volley.newRequestQueue(co).add(tokenReq);
    }
    public void getKeyInformationSupportedByAirConditioner(DeviceBean device,DeviceBean remote, String token, Context co) {
        String t = String.valueOf(Calendar.getInstance().getTimeInMillis());
        String url = "/v2.0/infrareds/" + device.devId + "/remotes/" + remote.devId + "/keys";
        String unlockUrl = "https://openapi.tuyaeu.com"+url;
        JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.GET, unlockUrl, null, response -> Log.d("IRRequest",response.toString())
                , error -> Log.d("IRRequest",error.toString())) {

        };
        Volley.newRequestQueue(co).add(tokenReq);
    }


    // add & delete remote controller
    public void addRemote(DeviceBean device, Room room, Context co, SendOrderCallback callback) {
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        if (brand == null) {
            new MessageDialog("No brand selected", "error", co);
            return;
        }
        String deviceName;
        if (room.getIR_BControl1() == null) {
            deviceName = device.name+"Control1";
        }
        else if (room.getIR_BControl2() == null) {
            deviceName = device.name+"Control2";
        }
        else if (room.getIR_BControl3() == null) {
            deviceName = device.name+"Control3";
        }
        else if (room.getIR_BControl4() == null) {
            deviceName = device.name+"Control4";
        }
        else {
            new MessageDialog("all room controllers added","no space",co);
            return;
        }
        String finalDeviceName = deviceName;
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());

        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+device.devId+"/remotes";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("remote_index", index.getIndex());
                    params.put("category_id", category.category_id);
                    params.put("brand_id", brand.brand_id);
                    params.put("brand_name", brand.brand_name);
                    params.put("remote_name", finalDeviceName);
                } catch (JSONException e) {
                    callback.onFailed(e.getMessage());
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    callback.onFailed(e.getMessage());
                }
                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess("done")
                , error -> callback.onFailed(error.toString())
                ) {
                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                new MessageDialog(error,"error",co);
            }
        });
    }
    public void deleteRemote(DeviceBean remote, Context co, SendOrderCallback callback) {
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
                @Override
                public void onSuccess(String token) {
                    String url = "/v2.0/infrareds/"+remote.getParentId()+"/remotes/"+remote.devId;
                    String unlockUrl = "https://openapi.tuyaeu.com"+url;
                    JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.DELETE, unlockUrl, null, response -> callback.onSuccess(response.toString())
                            , error -> callback.onFailed(error.toString())) {

                    };
                    Volley.newRequestQueue(co).add(tokenReq);
                }

                @Override
                public void onFailed(String error) {
                    callback.onFailed(error);
                }
            });
    }


    // test commands
    public void sendStandardCommand(DeviceBean device,Context co, SendOrderCallback callback) {
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        if (brand == null) {
            new MessageDialog("No brand selected", "error", co);
            return;
        }
        if (index == null) {
            new MessageDialog("No index selected", "error", co);
            return;
        }
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+device.devId+"/air-conditioners/testing/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("remote_index", index.getIndex());
                    params.put("category_id", category.category_id);
                    params.put("code", "power");
                    params.put("value", "1");
                } catch (JSONException e) {
                    new MessageDialog(e.getMessage(), "error", co);
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    new MessageDialog(e.getMessage(), "error", co);
                }


                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                        , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                new MessageDialog(error, "error", co);
            }
        });

    }
    public void sendPowerTestCommend(DeviceBean device,Context co, SendOrderCallback callback) {
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        if (brand == null) {
            new MessageDialog("No brand selected", "error", co);
            return;
        }
        if (index == null) {
            new MessageDialog("No index selected", "error", co);
            return;
        }
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+device.devId+"/air-conditioners/testing/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("remote_index", index.getIndex());
                    params.put("category_id", category.category_id);
                    params.put("code", "power");
                    params.put("value", "1");
                } catch (JSONException e) {
                    callback.onFailed(e.getMessage());
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    callback.onFailed(e.getMessage());
                }
                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                        , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                new MessageDialog(error, "error", co);
            }
        });

    }
    public void sendTempTestCommend(DeviceBean device,Context co, SendOrderCallback callback) {
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        if (brand == null) {
            new MessageDialog("No brand selected", "error", co);
            return;
        }
        if (index == null) {
            new MessageDialog("No index selected", "error", co);
            return;
        }
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+device.devId+"/air-conditioners/testing/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("remote_index", index.getIndex());
                    params.put("category_id", category.category_id);
                    params.put("code", "temp");
                    params.put("value", "24");
                } catch (JSONException e) {
                    callback.onFailed(e.getMessage());
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    callback.onFailed(e.getMessage());
                }
                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                        , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                new MessageDialog(error, "error", co);
            }
        });
    }
    public void sendWindTestCommend(DeviceBean device,Context co, SendOrderCallback callback) {
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        if (brand == null) {
            new MessageDialog("No brand selected", "error", co);
            return;
        }
        if (index == null) {
            new MessageDialog("No index selected", "error", co);
            return;
        }
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+device.devId+"/air-conditioners/testing/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("remote_index", index.getIndex());
                    params.put("category_id", category.category_id);
                    params.put("code", "power");
                    params.put("value", "1");
                } catch (JSONException e) {
                    new MessageDialog(e.getMessage(), "error", co);
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    new MessageDialog(e.getMessage(), "error", co);
                }


                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                        , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                new MessageDialog(error, "error", co);
            }
        });
    }
    public void sendCombinationTestCommand(DeviceBean device,Context co, SendOrderCallback callback) {
        if (category == null) {
            new MessageDialog("No category selected", "error", co);
            return;
        }
        if (brand == null) {
            new MessageDialog("No brand selected", "error", co);
            return;
        }
        if (index == null) {
            new MessageDialog("No index selected", "error", co);
            return;
        }
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+device.devId+"/air-conditioners/testing/scenes/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("remote_index", index.getIndex());
                    params.put("category_id", category.category_id);
                    params.put("power", "1");
                    params.put("mode", "0");
                    params.put("temp", "24");
                    params.put("wind", "0");
                } catch (JSONException e) {
                    new MessageDialog(e.getMessage(), "error", co);
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    new MessageDialog(e.getMessage(), "error", co);
                }


                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                        , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                new MessageDialog(error, "error", co);
            }
        });
    }


    // send single command
    public void sendSingleCommand(DeviceBean remote, Context co,String code,String value,SendOrderCallback callback) {
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+remote.getParentId()+"/air-conditioners/"+remote.devId+"/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("code", code);
                    params.put("value", value);
                } catch (JSONException e) {
                    callback.onFailed(e.getMessage());
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    callback.onFailed(e.getMessage());
                }
                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                        , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                callback.onFailed(error);
            }
        });
    }
    public void powerOn(DeviceBean remote, Context co,SendOrderCallback callback) {
        sendSingleCommand(remote, co, powerCode, POWER_ON, new SendOrderCallback() {
            @Override
            public void onSuccess(String result) {
                callback.onSuccess(result);
            }

            @Override
            public void onFailed(String error) {
                callback.onFailed(error);
            }
        });
    }
    public void powerOff(DeviceBean remote, Context co,SendOrderCallback callback) {
        sendSingleCommand(remote, co, powerCode, POWER_OFF, new SendOrderCallback() {
            @Override
            public void onSuccess(String result) {
                callback.onSuccess(result);
            }

            @Override
            public void onFailed(String error) {
                callback.onFailed(error);
            }
        });
    }
    public void setTemperature(DeviceBean remote, Context co,String temp,SendOrderCallback callback) {
        sendSingleCommand(remote,co,tempCode,temp,callback);
    }
    void setMode(DeviceBean remote, Context co,String mode,SendOrderCallback callback) {
        sendSingleCommand(remote, co, modeCode, mode, callback);
    }
    public void setCoolingMode(DeviceBean remote, Context co,SendOrderCallback callback) {
        setMode(remote, co, COOLING_MODE, callback);
    }
    public void setHeatingMode(DeviceBean remote, Context co,SendOrderCallback callback) {
        setMode(remote, co, HEATING_MODE, callback);
    }
    public void setAutoMode(DeviceBean remote, Context co,SendOrderCallback callback) {
        setMode(remote, co, AUTO_MODE, callback);
    }
    public void setAirSupplyMode(DeviceBean remote, Context co,SendOrderCallback callback) {
        setMode(remote, co, AIR_SUPPLY_MODE, callback);
    }
    public void setDehumidificationMode(DeviceBean remote, Context co,SendOrderCallback callback) {
        setMode(remote, co, DEHUMIDIFICATION_MODE, callback);
    }
    void setWind(DeviceBean remote, Context co,String wind,SendOrderCallback callback) {
        sendSingleCommand(remote, co, windCode, wind, callback);
    }
    public void setFanAuto(DeviceBean remote, Context co,SendOrderCallback callback) {
        setWind(remote, co, FAN_AUTO, callback);
    }
    public void setFanLow(DeviceBean remote, Context co,SendOrderCallback callback) {
        setWind(remote, co, FAN_LOW, callback);
    }
    public void setFanMiddle(DeviceBean remote, Context co,SendOrderCallback callback) {
        setWind(remote, co, FAN_MIDDLE, callback);
    }
    public void setFanHigh(DeviceBean remote, Context co,SendOrderCallback callback) {
        setWind(remote, co, FAN_HIGH, callback);
    }


    // send multiple commands
    public void sendMultipleKeys(DeviceBean remote, Context co,String power,String temp,String mode,String wind,SendOrderCallback callback) {
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new GetTuyaApiTokenCallback() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+remote.getParentId()+"/air-conditioners/"+remote.devId+"/scenes/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("power", power);
                    params.put("temp", temp);
                    params.put("mode", mode);
                    params.put("wind", wind);
                } catch (JSONException e) {
                    callback.onFailed(e.getMessage());
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    callback.onFailed(e.getMessage());
                }
                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                callback.onFailed(error);
            }
        });
    }
    public void getAirConditionStatus(DeviceBean remote, String token, Context co) {
        String t = String.valueOf(Calendar.getInstance().getTimeInMillis());
        String url = "/v2.0/infrareds/"+remote.getParentId()+"/remotes/"+remote.devId+"/ac/status";
        String unlockUrl = "https://openapi.tuyaeu.com"+url;

        JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.GET, unlockUrl, null, response -> Log.d("IRRequest",response.toString())
                , error -> Log.d("IRRequest",error.toString())) {

        };
        Volley.newRequestQueue(co).add(tokenReq);
    }
}
